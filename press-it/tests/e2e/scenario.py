"""
Scénario de bout en bout : démarre un serveur PHP sur une base temporaire et
vérifie la démonstration, les droits et la sécurité. Vos données ne sont pas touchées.

Usage (depuis press-it/) : composer test:e2e
"""
import datetime
import json
import http.cookiejar
import os
import pathlib
import re
import sqlite3
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = pathlib.Path(__file__).resolve().parents[2]
with socket.socket() as free:
    free.bind(('127.0.0.1', 0))
    ADDRESS = f'127.0.0.1:{free.getsockname()[1]}'
BASE = 'http://' + ADDRESS
fails = []
count = 0


def check(label, condition, detail=''):
    global count
    count += 1
    if not condition:
        fails.append(label + ' ' + str(detail)[:600])


def api(client, method, path, body=None, content_type='application/json'):
    """Appel JSON de l'API avec la session de ce client : (code, en-têtes, JSON ou None)."""
    data = json.dumps(body).encode() if body is not None else None
    request = urllib.request.Request(BASE + path, data, method=method)
    if data is not None:
        request.add_header('Content-Type', content_type)
    try:
        r = client.opener.open(request, timeout=20)
        code, headers, text = r.status, r.headers, r.read().decode()
    except urllib.error.HTTPError as e:
        code, headers, text = e.code, e.headers, e.read().decode()
    try:
        return code, headers, json.loads(text) if text else None
    except ValueError:
        return code, headers, text


def card(client, dashboard, ident):
    """Chiffre d'une carte du tableau de bord et nombre de lignes de la liste liée."""
    link, value = re.search(rf'href="([^"]+)"><span>[^<]+</span><strong id="{ident}">(\d+)<', dashboard).groups()
    listed = re.search(r'<strong>(\d+)</strong> dépôt', client.get(link.replace(BASE, ''))[1])
    return int(value), int(listed.group(1)) if listed else 0


def last_link(kind):
    """Dernier lien envoyé par e-mail (les e-mails sont écrits dans un fichier local)."""
    mails = open('app/log/mails.log', encoding='utf-8').read()
    return re.findall(rf'/{kind}/[a-f0-9]+', mails)[-1]


class Client:
    def __init__(self):
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.last = ''

    def request(self, path, data=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            r = self.opener.open(BASE + path, body, timeout=20)
            code, self.last, url = r.status, r.read().decode(), r.geturl()
        except urllib.error.HTTPError as e:
            code, self.last, url = e.code, e.read().decode(), e.geturl()
        return code, self.last, url.replace(BASE, '')

    def token(self, name):
        m = re.search(f'name="{name}" value="([a-f0-9]+)"', self.last)
        return m.group(1) if m else ''

    def get(self, path):
        return self.request(path)

    def post(self, form_page, path, data):
        self.get(form_page)
        data = dict(data, _csrf=self.token('_csrf'))
        if self.token('form_token'):
            data['form_token'] = self.token('form_token')
        return self.request(path, data)

    def login(self, email, password='Pressing2026!'):
        return self.post('/login', '/login', {'email': email, 'password': password})


os.chdir(ROOT)
database = pathlib.Path(tempfile.gettempdir()) / f'press-it-e2e-{os.getpid()}.sqlite'
os.environ['DB_SQLITE_PATH'] = str(database)  # prioritaire sur .env
subprocess.run(['php', 'bin/init-db.php'], check=True, capture_output=True)
server = subprocess.Popen(['php', '-S', ADDRESS, '-t', 'public'], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
time.sleep(1.5)
try:
    visitor = Client()
    code, html, _ = visitor.get('/')
    check('accueil et tarifs', code == 200 and 'Lavage couette' in html, html)
    check('hello 404', visitor.get('/inexistant')[0] == 404)
    for p in ['/orders', '/customers', '/dashboard', '/users', '/trash', '/profile']:
        check('visiteur redirigé ' + p, visitor.get(p)[2] == '/login', visitor.get(p)[:1])
    check('POST sans CSRF', visitor.request('/login', {'email': 'x'})[0] == 403)

    # Inscription -> attente -> validation -> connexion
    new = Client()
    code, html, url = new.post('/register', '/register', {'name': 'Testeur', 'email': 'test@press-it.test', 'password': 'MotDePasse1'})
    check('inscription', url == '/login' and 'valider' in html, html)
    check('compte en attente refusé', 'attend la validation' in new.login('test@press-it.test', 'MotDePasse1')[1])
    admin = Client()
    check('connexion admin', admin.login('admin@press-it.test')[2] == '/orders', admin.last)
    admin.post('/users', '/users/6', {'role': 'employee', 'status': 'active'})
    check('connexion après validation', new.login('test@press-it.test', 'MotDePasse1')[2] == '/profile', new.last)

    # Vérification de l'adresse e-mail
    check('adresse non vérifiée signalée', 'Adresse non vérifiée' in new.get('/profile')[1], new.last)
    for p in ['/orders', '/customers']:
        check('accès limité avant vérification ' + p, new.get(p)[2] == '/profile', new.last)
    first = last_link('email/verify')
    check('renvoi du lien', 'nouveau lien' in new.post('/profile', '/email/resend', {})[1], new.last)
    check('ancien lien remplacé', new.get(first)[0] == 410, new.last)
    check('adresse confirmée', 'Adresse e-mail confirmée' in new.get(last_link('email/verify'))[1], new.last)
    check('accès ouvert après vérification', new.get('/orders')[2] == '/orders', new.last)

    emp, other, boss = Client(), Client(), Client()
    emp.login('employe@press-it.test')
    other.login('employe2@press-it.test')
    boss.login('gestionnaire@press-it.test')

    # Droits de chaque route réservée (corbeille, journal et préférences comprises)
    management = ['/dashboard', '/trash', '/products/create', '/products/1/edit', '/products/1/delete',
                  '/categories/create', '/categories/1/edit', '/categories/1/delete', '/customers/1/delete', '/orders/1/delete']
    admin_only = ['/users', '/admin/journal', '/trash/customers/1/purge']
    for p in management + admin_only + ['/products', '/categories', '/customers/create', '/orders/create']:
        check('visiteur refusé ' + p, visitor.get(p)[2] == '/login', visitor.last)
    for p in management + admin_only:
        check('employé refusé ' + p, emp.get(p)[0] == 403)
    for p in admin_only:
        check('gestionnaire refusé ' + p, boss.get(p)[0] == 403)
    for p in ['/products', '/categories', '/trash/customers/1/restore', '/products/1/delete', '/users/3']:
        check("envoi refusé à l'employé " + p, emp.post('/orders', p, {})[0] == 403)
    for p in ['/users/3', '/trash/customers/1/purge']:
        check('envoi refusé au gestionnaire ' + p, boss.post('/orders', p, {})[0] == 403)
    check('préférences réservées aux comptes connectés', visitor.post('/login', '/profile/preferences', {'language': 'en'})[2] == '/login')

    # Client avec erreur puis correction
    code, html, _ = emp.post('/customers/create', '/customers', {'name': 'Démo Client', 'phone': 'abc'})
    check('erreur près du champ, saisie conservée', code == 422 and 'phone-error' in html and 'Démo Client' in html, html)
    code, html, url = emp.post('/customers/create', '/customers', {'name': 'Démo Client', 'phone': '034 00 000 00'})
    check('client créé', url.startswith('/customers/') and 'Client enregistré' in html, html)
    cid = url.split('/')[-1]
    check('modification client', 'Client modifié' in emp.post(f'/customers/{cid}/edit', f'/customers/{cid}', {'name': 'Démo Client 2', 'phone': '034 00 000 00'})[1], emp.last)
    check('404 client', emp.get('/customers/99999')[0] == 404)
    check('employé ne supprime pas', emp.get(f'/customers/{cid}/delete')[0] == 403)

    # Commande de deux lignes
    pickup = (datetime.date.today() + datetime.timedelta(days=3)).isoformat()
    order = {'customer_id': cid, 'deposit': '1000', 'pickup_date': pickup,
             'lines[0][product_id]': '1', 'lines[0][quantity]': '2',
             'lines[1][product_id]': '4', 'lines[1][quantity]': '1', 'lines[2][product_id]': '', 'lines[2][quantity]': '1'}
    emp.get('/orders/create')
    full = dict(order, _csrf=emp.token('_csrf'), form_token=emp.token('form_token'))
    code, html, url = emp.request('/orders', full)
    check('commande créée, total 21 000', url.startswith('/orders/') and '21 000 Ar' in html, html)
    oid = url.split('/')[-1]
    check('double envoi refusé', 'déjà été enregistré' in emp.request('/orders', full)[1], emp.last)
    check('erreur sans ligne', emp.post('/orders/create', '/orders', {'customer_id': cid, 'deposit': '0', 'pickup_date': pickup})[0] == 422, emp.last)
    check('acompte trop grand', 'dépasse' in emp.post('/orders/create', '/orders', dict(order, deposit='999999'))[1], emp.last)

    # Prix figé
    boss.post('/products/1/edit', '/products/1', {'category_id': '1', 'name': 'Lavage et repassage chemise', 'price': '5000', 'delay_days': '2', 'stock': ''})
    code, html, url = emp.post(f'/orders/{oid}/edit', f'/orders/{oid}', order)
    check('prix figé après modification', '21 000 Ar' in html, html)

    # Droits sur la commande d'un autre
    check('autre employé consulte', other.get(f'/orders/{oid}')[0] == 200)
    check('autre employé ne modifie pas', other.get(f'/orders/{oid}/edit')[0] == 403)
    check('autre employé ne change pas le statut', other.post('/orders', f'/orders/{oid}/status', {'status': 'processing'})[0] == 403)
    check('employé ne peut pas annuler', emp.post('/orders', f'/orders/{oid}/status', {'status': 'cancelled'})[0] == 403)
    check('statut suivant', 'En traitement' in emp.post(f'/orders/{oid}', f'/orders/{oid}/status', {'status': 'processing'})[1], emp.last)
    check('historique avec ancien statut', 'Déposé → En traitement par Employé Démo' in emp.get(f'/orders/{oid}')[1], emp.last)
    check('saut de statut refusé', emp.post(f'/orders/{oid}', f'/orders/{oid}/status', {'status': 'collected'})[0] == 403)
    check('client avec dépôt en cours protégé', 'Suppression impossible' in boss.post(f'/customers/{cid}', f'/customers/{cid}/delete', {})[1], boss.last)
    check('gestionnaire annule', 'Annulé' in boss.post(f'/orders/{oid}', f'/orders/{oid}/status', {'status': 'cancelled'})[1], boss.last)

    # Listes, tri, recherche, filtres
    check('filtre + tri', emp.get('/orders?status=collected&sort=total&dir=desc')[0] == 200 and 'page' in emp.last, emp.last)
    check('aucun résultat', 'Aucun client ne correspond' in emp.get('/customers?q=zzzzz')[1], emp.last)
    check('tri injecté ignoré', emp.get('/customers?sort=1%3BDROP&dir=x')[0] == 200)
    check('pagination', 'Page 2 /' in emp.get('/customers?page=2')[1], emp.last)
    check('filtres combinés', emp.get('/orders?q=Rakoto&category=1&from=2020-01-01&to=2030-01-01')[0] == 200, emp.last)

    # Tableau de bord cohérent avec la liste
    check('employé sans tableau de bord', emp.get('/dashboard')[0] == 403)
    start = datetime.date.today().replace(day=1).isoformat()
    end = datetime.date.today().isoformat()
    code, html, _ = boss.get(f'/dashboard?from={start}&to={end}')
    check('tableau de bord', code == 200, html)
    revenue = re.search(r'id="revenue">([^<]+)<', html)
    boss.get(f'/orders?from={start}&to={end}')
    amount = re.search(r'id="amount">([^<]+)<', boss.last)
    check('totaux identiques', revenue and amount and revenue.group(1) == amount.group(1), (revenue and revenue.group(1), amount and amount.group(1)))

    # Alertes : le chiffre affiché est celui de la liste filtrée
    late = int(re.search(r'id="late">(\d+)<', html).group(1))
    listed = re.search(r'<strong>(\d+)</strong> dépôt', boss.get('/orders?late=1')[1])
    check('alerte retard = liste filtrée', late >= 1 and listed and int(listed.group(1)) == late, (late, listed))
    low = int(re.search(r'id="low-stock">(\d+)<', html).group(1))
    rows = boss.get('/products?stock=low')[1]
    check('alerte stock bas = liste filtrée', low == 1 and 'Lavage couette' in rows and 'Entretien lamba' not in rows, rows)

    for ident in ['today', 'pending', 'ready']:
        shown, listed = card(boss, html, ident)
        check('carte ' + ident + ' = liste', shown == listed, (shown, listed))

    emp.get('/orders?status=ready&sort=total&dir=desc')
    kept = 'href="/orders?status=ready&amp;sort=total&amp;dir=desc"'
    check("filtres gardés par le fil d'Ariane", kept in emp.get(f'/orders/{oid}')[1], emp.last)
    check('filtres gardés par Annuler', emp.get('/orders/create')[1].count(kept) == 2, emp.last)

    # Catalogue
    for p in ['/products', '/products/1', '/categories', '/categories/1', f'/customers/{cid}', f'/orders/{oid}']:
        check('page ' + p, emp.get(p)[0] == 200, emp.last)
    check('employé n\'écrit pas le catalogue', emp.get('/products/create')[0] == 403)
    check('catégorie créée', 'enregistrée' in boss.post('/categories/create', '/categories', {'name': 'Rideaux'})[1], boss.last)
    check('catégorie utilisée protégée', 'Suppression impossible' in boss.post('/categories', '/categories/1/delete', {})[1], boss.last)
    check('catégorie supprimée', 'corbeille' in boss.post('/categories', '/categories/6/delete', {})[1], boss.last)
    check('service créé', 'enregistré' in boss.post('/products/create', '/products', {'category_id': '1', 'name': 'Test', 'price': '100', 'delay_days': '1', 'stock': ''})[1], boss.last)
    boss.get('/products/create')
    twice = {'category_id': '1', 'name': 'Envoi répété', 'price': '100', 'delay_days': '1', 'stock': '',
             '_csrf': boss.token('_csrf'), 'form_token': boss.token('form_token')}
    boss.request('/products', twice)
    check('service non créé deux fois', 'déjà été enregistré' in boss.request('/products', twice)[1], boss.last)
    check('une seule ligne créée', boss.get('/products?q=r%C3%A9p%C3%A9t%C3%A9')[1].count('>Envoi répété</a>') == 1, boss.last)
    check('confirmation service', 'Confirmer' in boss.get('/products/9/delete')[1], boss.last)
    boss.post('/products', '/products/9/delete', {})

    # Suppression logique, corbeille
    check('suppression client', 'corbeille' in boss.post(f'/customers/{cid}', f'/customers/{cid}/delete', {})[1], boss.last)
    html = boss.get(f'/orders/{oid}')[1]
    check('pas de lien vers un client supprimé', 'client supprimé' in html and f'customers/{cid}"' not in html, html)
    check('absent de la liste', 'Aucun client' in boss.get('/customers?q=Démo'.replace('é', '%C3%A9'))[1], boss.last)
    check('corbeille', 'Démo Client 2' in boss.get('/trash')[1], boss.last)
    check('gestionnaire ne purge pas', boss.get(f'/trash/customers/{cid}/purge')[0] == 403)
    check('purge bloquée si lié', 'Impossible' in admin.post('/trash', f'/trash/customers/{cid}/purge', {})[1], admin.last)
    check('restauration', 'restauré' in boss.post('/trash', f'/trash/customers/{cid}/restore', {})[1], boss.last)
    check('purge catégorie', 'définitivement' in admin.post('/trash', '/trash/categories/6/purge', {})[1], admin.last)
    check('suppression dépôt', 'corbeille' in boss.post(f'/orders/{oid}', f'/orders/{oid}/delete', {})[1], boss.last)

    # Restauration : l'élément parent d'abord (service 9 et sa catégorie, dépôt et son client)
    boss.post('/categories/create', '/categories', {'name': 'Tapis'})
    carpet = re.findall(r'/categories/(\d+)', boss.get('/categories')[1])
    carpet = max(int(i) for i in carpet)
    boss.post('/products/create', '/products', {'category_id': str(carpet), 'name': 'Lavage tapis', 'price': '100', 'delay_days': '1', 'stock': ''})
    product = boss.last and re.search(r'/products/(\d+)/delete', boss.last).group(1)
    boss.post('/products', f'/products/{product}/delete', {})
    boss.post('/categories', f'/categories/{carpet}/delete', {})
    check('service non restauré sans sa catégorie', "Restaurez d'abord la catégorie" in boss.post('/trash', f'/trash/products/{product}/restore', {})[1].replace('&#039;', "'"), boss.last)
    boss.post('/trash', f'/trash/categories/{carpet}/restore', {})
    check('service restauré après sa catégorie', 'restauré' in boss.post('/trash', f'/trash/products/{product}/restore', {})[1], boss.last)

    boss.post(f'/customers/{cid}', f'/customers/{cid}/delete', {})
    check('dépôt non restauré sans son client', "Restaurez d'abord le client" in boss.post('/trash', f'/trash/orders/{oid}/restore', {})[1].replace('&#039;', "'"), boss.last)
    boss.post('/trash', f'/trash/customers/{cid}/restore', {})
    check('dépôt restauré après son client', 'restauré' in boss.post('/trash', f'/trash/orders/{oid}/restore', {})[1], boss.last)

    # Profil
    code, html, _ = new.post('/profile', '/profile', {'name': 'Testeur B', 'email': 'test@press-it.test', 'role': 'admin'})
    check('profil modifié, rôle ignoré', 'Testeur B<small>Employé ·' in html and new.get('/users')[0] == 403, html)
    check('e-mail sans mot de passe refusé', new.post('/profile', '/profile', {'name': 'T', 'email': 'b@press-it.test'})[0] == 422)
    check('ancien mot de passe faux', new.post('/profile', '/profile/password', {'old_password': 'x', 'password': 'NouveauPasse1'})[0] == 422)
    check('mot de passe changé', 'Mot de passe modifié' in new.post('/profile', '/profile/password', {'old_password': 'MotDePasse1', 'password': 'NouveauPasse1'})[1], new.last)

    # Changement d'adresse : l'ancienne reste active jusqu'à la confirmation
    new.post('/profile', '/profile', {'name': 'Testeur B', 'email': 'neuf@press-it.test', 'current_password': 'NouveauPasse1'})
    check('nouvelle adresse en attente', 'Nouvelle adresse en attente' in new.last and 'value="neuf@press-it.test"' not in new.get('/profile')[1], new.last)
    check('ancienne adresse conservée', Client().login('test@press-it.test', 'NouveauPasse1')[2] == '/orders')
    new.get(last_link('email/verify'))
    check('nouvelle adresse active', Client().login('neuf@press-it.test', 'NouveauPasse1')[2] == '/orders')

    # Préférences : langue et notifications, gardées côté serveur
    boss.post('/profile', '/profile/preferences', {'language': 'en'})
    check('interface en anglais', '<html lang="en">' in boss.get('/dashboard')[1] and 'Daily revenue' in boss.last, boss.last)
    check('alertes masquées si notifications désactivées', 'class="alertes"' not in boss.last, boss.last)
    elsewhere = Client()  # autre navigateur : aucun cookie commun
    elsewhere.login('gestionnaire@press-it.test')
    check('préférences retrouvées ailleurs', 'Drop-offs' in elsewhere.get('/orders')[1], elsewhere.last)
    check('langue propre à chaque compte', 'Drop-offs' not in emp.get('/orders')[1], emp.last)
    boss.post('/profile', '/profile/preferences', {'language': 'fr', 'notifications': '1'})
    check('retour au français avec alertes', 'class="alertes"' in boss.get('/dashboard')[1] and '<html lang="fr">' in boss.last, boss.last)
    check('langue inconnue refusée', 'Langue non disponible' in boss.post('/profile', '/profile/preferences', {'language': 'xx'})[1], boss.last)

    # Administration
    check('gestionnaire sans comptes', boss.get('/users')[0] == 403)
    check('pas ses propres droits', 'propres droits' in admin.post('/users', '/users/1', {'role': 'employee', 'status': 'disabled'})[1], admin.last)
    admin.post('/users', '/users/6', {'role': 'employee', 'status': 'disabled'})
    check('compte désactivé éjecté', new.get('/orders')[2] == '/login')
    check('journal', 'adresse e-mail vérifiée' in admin.get('/admin/journal')[1], admin.last)
    for name, client in [('employé', emp), ('gestionnaire', boss)]:
        check('journal refusé au ' + name, client.get('/admin/journal')[0] == 403)

    # API REST : v1 figée, v2 conforme au cahier, erreurs JSON, droits et en-têtes de dépréciation
    ae, ao, ab = emp, other, boss
    V1_FIELDS = {'id', 'customer_id', 'customer_name', 'status', 'deposit', 'total', 'pickup_date', 'created_at'}
    V2_FIELDS = {'id', 'customer_id', 'customer_name', 'status', 'deposit', 'total', 'date_retrait', 'date_depot'}
    code, headers, body = api(visitor, 'GET', '/api/v1/orders')
    check('API : 401 sans connexion', code == 401 and body == {'erreur': 'Connexion requise.'}, (code, body))
    check('API : 401 v2 au format v2', api(visitor, 'GET', '/api/v2/orders')[2]['erreur']['code'] == 'UNAUTHENTICATED')
    code, headers, body = api(ae, 'GET', '/api/v1/orders')
    check('API v1 : liste complète sans enveloppe', code == 200 and isinstance(body, list) and len(body) >= 20, (code, str(body)[:200]))
    check('API v1 : champs inchangés', all(set(o) == V1_FIELDS for o in body), set(body[0]))
    check('API v1 : montants en nombres', isinstance(body[0]['total'], int))
    check('API v1 : en-têtes de dépréciation', headers['Deprecation'] == 'true' and 'Sunset' in headers
          and headers['Link'] == '</api/v2/orders>; rel="successor-version"' and headers['X-API-Version'] == '1', dict(headers))
    check('API : type JSON', headers['Content-Type'].startswith('application/json'), headers['Content-Type'])
    code, headers, body = api(ae, 'GET', '/api/v2/orders?page=2&limite=5')
    check('API v2 : enveloppe et pagination', code == 200 and set(body) == {'data', 'meta'} and len(body['data']) == 5
          and body['meta']['page'] == 2 and body['meta']['limite'] == 5 and body['meta']['total'] >= 20, str(body)[:300])
    check('API v2 : champs et montants en objet', all(set(o) == V2_FIELDS for o in body['data'])
          and body['data'][0]['total']['devise'] == 'MGA', str(body['data'][0]))
    check('API v2 : pas de dépréciation', 'Deprecation' not in headers and headers['X-API-Version'] == '2', dict(headers))
    ready = api(ae, 'GET', '/api/v2/orders?statut=ready&limite=100')[2]
    check('API v2 : filtre par statut', ready['data'] and all(o['status'] == 'ready' for o in ready['data']), ready['meta'])
    check('API v2 : statut inconnu refusé', api(ae, 'GET', '/api/v2/orders?statut=zzz')[0] == 400)
    check('API v2 : limite bornée à 100', api(ae, 'GET', '/api/v2/orders?limite=5000')[2]['meta']['limite'] == 100)
    versions = api(visitor, 'GET', '/api')[2]
    check('API : liste des versions publique', [v['version'] for v in versions['versions']] == ['v1', 'v2'], versions)

    new_order = {'customer_id': 1, 'deposit': 1000, 'pickup_date': '2030-01-01', 'lines': [{'product_id': 1, 'quantity': 2}]}
    code, headers, body = api(ae, 'POST', '/api/v1/orders', new_order)
    api_id = body['id'] if isinstance(body, dict) else 0
    check('API : création 201 et Location', code == 201 and headers['Location'] == f'/api/v1/orders/{api_id}'
          and body['total'] == sum(l['quantity'] * l['unit_price'] for l in body['lines']), (code, body))
    check('API : le dépôt créé apparaît sur le site', f'Dépôt n° {api_id}' in ae.get(f'/orders/{api_id}')[1], ae.last[:200])
    code, headers, body = api(ae, 'POST', '/api/v1/orders', {'customer_id': 1, 'deposit': -5})
    check('API v1 : validation 400 avec un message', code == 400 and isinstance(body['erreur'], str) and body['erreur'].startswith('deposit :'), body)
    code, headers, body = api(ae, 'POST', '/api/v2/orders', {'customer_id': 1, 'deposit': -5})
    check('API v2 : validation 400 champ par champ', code == 400 and body['erreur']['code'] == 'VALIDATION'
          and {'deposit', 'pickup_date', 'lines'} <= set(body['erreur']['champs']), body)
    check('API : corps JSON invalide', api(ae, 'POST', '/api/v1/orders', [1, 2])[0] == 400)
    check('API : type de contenu exigé', api(ae, 'POST', '/api/v1/orders', new_order, 'text/plain')[0] == 415)
    code, headers, body = api(ae, 'GET', '/api/v1/orders/99999')
    check('API : 404 JSON', code == 404 and body == {'erreur': 'Dépôt introuvable.'}, (code, body))
    check('API : route inconnue en JSON', api(ae, 'GET', '/api/v1/inconnu')[2] == {'erreur': 'Route introuvable.'})
    check('API : version inconnue en JSON', api(ae, 'GET', '/api/v9/orders')[0] == 404 and 'Deprecation' not in api(ae, 'GET', '/api/v9/orders')[1])
    code, headers, body = api(ae, 'PATCH', f'/api/v1/orders/{api_id}', new_order)
    check('API : 405 avec Allow', code == 405 and headers['Allow'] == 'GET, PUT, DELETE', (code, dict(headers)))
    check("API : modification d'un dépôt d'un autre employé refusée", api(ao, 'PUT', f'/api/v1/orders/{api_id}', new_order)[0] == 403)
    code, headers, body = api(ae, 'PUT', f'/api/v1/orders/{api_id}', dict(new_order, deposit=2000))
    check('API : modification 200', code == 200 and body['deposit'] == 2000, (code, body))
    check('API : statut suivant accepté', api(ae, 'PUT', f'/api/v1/orders/{api_id}', {'status': 'processing'})[2]['status'] == 'processing')
    check('API : saut de statut refusé', api(ae, 'PUT', f'/api/v1/orders/{api_id}', {'status': 'collected'})[0] == 400)
    check("API : annulation réservée à la gestion", api(ae, 'PUT', f'/api/v1/orders/{api_id}', {'status': 'cancelled'})[0] == 403)
    check('API : suppression réservée à la gestion', api(ae, 'DELETE', f'/api/v1/orders/{api_id}')[0] == 403)
    code, headers, body = api(ab, 'DELETE', f'/api/v2/orders/{api_id}')
    check('API : suppression 204 sans corps', code == 204 and body is None, (code, body))
    check('API : dépôt supprimé introuvable', api(ae, 'GET', f'/api/v2/orders/{api_id}')[2]['erreur']['code'] == 'NOT_FOUND')
    check('API : dépôt supprimé en corbeille', f'Dépôt n° {api_id}' in ab.get('/trash')[1])

    # Déconnexion
    check('déconnexion', 'déconnecté' in emp.post('/orders', '/logout', {})[1] and emp.get('/orders')[2] == '/login', emp.last)

    # Limite d'essais de connexion
    intruder = Client()
    for _ in range(5):
        code, html, url = intruder.login('gestionnaire@press-it.test', 'faux')
    check('blocage au 5e échec', code == 429 and url == '/login' and '<fieldset class="plain" disabled>' in html, html)
    check('bon mot de passe refusé pendant le blocage', intruder.login('gestionnaire@press-it.test')[0] == 429)
    code, html, _ = intruder.get('/login')
    check('blocage gardé après rechargement', code == 429 and 'data-countdown' in html, html)
    with sqlite3.connect(database) as db:  # simule les 3 minutes écoulées
        db.execute("UPDATE login_attempts SET attempted_at = datetime(attempted_at, '-1 day')")
    db.close()
    code, html, _ = intruder.get('/login')
    check('formulaire réactivé après le délai', code == 200 and 'disabled' not in html, html)
    for _ in range(5):
        intruder.login('gestionnaire@press-it.test', 'faux')
    check('autres comptes non bloqués', Client().login('admin@press-it.test')[2] == '/orders')

    # Journal : connexions échouées, filtres, aucune donnée sensible
    html = admin.get('/admin/journal?action=connexion+%C3%A9chou%C3%A9e')[1]
    check('connexions échouées journalisées', '<td>connexion échouée</td>' in html and '<td>connexion</td>' not in html, html)
    html = admin.get('/admin/journal?user=3&from=2020-01-01&to=2030-01-01')[1]
    check('filtre par utilisateur et date', '<td>Employé Démo</td>' in html and '<td>Admin Démo</td>' not in html, html)
    check('filtre sans résultat', 'Aucune action' in admin.get('/admin/journal?to=2000-01-01')[1], admin.last)
    with sqlite3.connect(database) as db:
        written = str(db.execute('SELECT action, entity FROM audit_logs').fetchall())
    db.close()
    check('ni mot de passe ni jeton dans le journal', 'Pressing2026' not in written and 'faux' not in written and not re.search(r'[a-f0-9]{64}', written))

    # Mot de passe oublié (e-mail écrit dans le journal local)
    visitor.post('/password/forgot', '/password/forgot', {'email': 'employe@press-it.test'})
    link = last_link('password/reset')
    check('réinitialisation', 'Mot de passe modifié' in visitor.post(link, link, {'password': 'AutrePasse1'})[1], visitor.last)
    code, html, _ = visitor.get(link)
    check('lien à usage unique', code == 410 and 'plus valable' in html, html)

    def forgot(email):
        return visitor.post('/password/forgot', '/password/forgot', {'email': email})

    forgot('admin@press-it.test')
    link = last_link('password/reset')
    with sqlite3.connect(database) as db:  # simule l'heure écoulée
        db.execute("UPDATE password_resets SET expires_at = datetime(expires_at, '-1 day')")
    db.close()
    code, html, _ = visitor.get(link)
    check('lien expiré refusé avec un message clair', code == 410 and 'a expiré' in html, html)

    known = re.search(r'role="status">([^<]+)<', forgot('gestionnaire@press-it.test')[1])
    unknown = re.search(r'role="status">([^<]+)<', forgot('personne@press-it.test')[1])
    check('même message pour une adresse inconnue', known and unknown and known.group(1) == unknown.group(1), (known, unknown))

    for _ in range(2):
        forgot('personne@press-it.test')
    code, html, _ = forgot('personne@press-it.test')
    check('limite de demandes appliquée', code == 429 and 'Trop de demandes' in html, html)
    check('limite propre à chaque adresse', forgot('employe2@press-it.test')[0] == 200)
finally:
    server.terminate()
    server.wait()
    database.unlink(missing_ok=True)

print(f'{count - len(fails)}/{count} vérifications réussies')
for f in fails:
    print('ÉCHEC :', f)
sys.exit(1 if fails else 0)
