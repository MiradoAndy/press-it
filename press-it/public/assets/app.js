// press-it : améliorations progressives. Tout fonctionne aussi sans JavaScript.

// Envoi des formulaires : retour visuel, protection contre le double clic et perte de connexion.
// Le formulaire ne part que si le serveur répond : sinon la page, donc la saisie, reste en place.
const network = document.getElementById('reseau');
const retry = network.querySelector('button');
const probe = document.currentScript.src; // petit fichier du serveur, demandé sans cache
let waiting = null; // formulaire qui n'a pas pu partir

const warn = (message) => {
    network.querySelector('p').textContent = message;
    retry.hidden = !waiting;
    network.hidden = false;
};

const serverReachable = async () => {
    if (!navigator.onLine) return false;
    try {
        await fetch(probe, { method: 'HEAD', cache: 'no-store', signal: AbortSignal.timeout(8000) });
        return true;
    } catch {
        return false;
    }
};

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (form.method !== 'post') return;
    event.preventDefault();
    const button = form.querySelector('button:not([type="button"])');
    if (button?.disabled) return;
    const label = button?.innerHTML;
    if (button) {
        button.disabled = true;
        button.textContent = 'Envoi en cours…';
    }
    if (await serverReachable()) {
        form.submit();
        return;
    }
    if (button) {
        button.disabled = false;
        button.innerHTML = label;
    }
    waiting = form;
    warn(network.dataset.failed);
});

retry.addEventListener('click', () => waiting.requestSubmit());
window.addEventListener('offline', () => warn(network.dataset.offline));
window.addEventListener('online', () => {
    if (waiting) warn(network.dataset.online);
    else network.hidden = true;
});
if (!navigator.onLine) warn(network.dataset.offline);

// Retour arrière : réactive les boutons d'une page remise en mémoire
window.addEventListener('pageshow', (event) => {
    if (event.persisted) location.reload();
});

// Connexion bloquée : compte à rebours, puis rechargement qui réactive le formulaire
const countdown = document.querySelector('[data-countdown]');
if (countdown) {
    const end = Date.now() + Number(countdown.dataset.countdown) * 1000;
    const timer = setInterval(() => {
        const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        countdown.textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
        if (left === 0) {
            clearInterval(timer);
            location.reload();
        }
    }, 1000);
}

// Accueil : le menu sans fond change de couleur après la photo
const hero = document.querySelector('.hero');
if (hero) {
    const topbar = document.querySelector('.topbar');
    const paint = () => topbar.classList.toggle('past-hero', window.scrollY > hero.offsetHeight - topbar.offsetHeight);
    window.addEventListener('scroll', paint, { passive: true });
    paint();
}

// Recherche et filtres : envoi après 400 ms sans saisie
document.querySelectorAll('form[data-live]').forEach((form) => {
    let timer;
    form.addEventListener('input', (event) => {
        clearTimeout(timer);
        const delay = event.target.type === 'search' ? 400 : 0;
        timer = setTimeout(() => form.requestSubmit(), delay);
    });
    const search = form.querySelector('input[type="search"]');
    if (search && search.value) {
        search.focus();
        search.setSelectionRange(search.value.length, search.value.length);
    }
});

// Saisie d'un dépôt : ajout de lignes et total estimé
const lines = document.querySelector('[data-lines]');
if (lines) {
    const total = document.querySelector('[data-total]');
    const refresh = () => {
        let sum = 0;
        lines.querySelectorAll('.line').forEach((line) => {
            const option = line.querySelector('select').selectedOptions[0];
            sum += Number(option.dataset.price || 0) * Number(line.querySelector('input').value || 0);
        });
        total.textContent = sum.toLocaleString('fr-FR') + ' Ar';
    };
    document.querySelector('[data-add-line]').addEventListener('click', () => {
        const index = lines.children.length;
        const copy = lines.lastElementChild.cloneNode(true);
        copy.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace(/\[\d+\]/, `[${index}]`);
            field.value = field.tagName === 'SELECT' ? '' : 1;
        });
        lines.append(copy);
    });
    lines.addEventListener('input', refresh);
    refresh();
}

// Mots de passe : bouton en forme d'œil pour afficher ou masquer la saisie
const eye = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="barre" d="M4 4l16 16"/></svg>';
document.querySelectorAll('input[type="password"]').forEach((input) => {
    const box = document.createElement('span');
    box.className = 'password';
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.innerHTML = eye;
    toggle.setAttribute('aria-label', 'Afficher le mot de passe');
    toggle.setAttribute('aria-pressed', 'false');
    input.before(box);
    box.append(input, toggle);
    toggle.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(show));
    });
});
