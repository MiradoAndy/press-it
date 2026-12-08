// press-it : améliorations progressives. Tout fonctionne aussi sans JavaScript.

// Retour visuel et protection contre le double envoi
document.addEventListener('submit', (event) => {
    if (event.target.method !== 'post') return;
    const button = event.target.querySelector('button:not([type="button"])');
    if (button) {
        button.disabled = true;
        button.textContent = 'Envoi en cours…';
    }
});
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
