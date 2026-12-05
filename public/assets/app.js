/*
 * SagePilot — comportements de l'interface.
 * Aucun script inline (politique CSP stricte) : les graphiques lisent leur
 * configuration dans l'attribut data-graphique (JSON produit côté serveur).
 */
(function () {
  'use strict';

  const fmtNombre = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
  const abrege = (v) => {
    const a = Math.abs(v);
    if (a >= 1e9) return (v / 1e9).toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + ' Md';
    if (a >= 1e6) return (v / 1e6).toLocaleString('fr-FR', { maximumFractionDigits: 0 }) + ' M';
    if (a >= 1e3) return (v / 1e3).toLocaleString('fr-FR', { maximumFractionDigits: 0 }) + ' k';
    return fmtNombre.format(v);
  };
  const formats = {
    montant: { axe: abrege, info: (v) => fmtNombre.format(v) + ' Ar' },
    pct: { axe: (v) => v + ' %', info: (v) => v.toLocaleString('fr-FR', { maximumFractionDigits: 1 }) + ' %' },
    nombre: { axe: abrege, info: (v) => fmtNombre.format(v) },
  };

  // Palette « aurore » : les couleurs historiques des gabarits PHP sont remappées ici,
  // pour garder une seule source de vérité visuelle côté client.
  const degrade = (ctx, haut, bas, horizontal) => {
    const { chart } = ctx;
    const zone = chart.chartArea;
    if (!zone) return haut;
    const g = horizontal
      ? chart.ctx.createLinearGradient(zone.left, 0, zone.right, 0)
      : chart.ctx.createLinearGradient(0, zone.bottom, 0, zone.top);
    g.addColorStop(0, bas);
    g.addColorStop(1, haut);
    return g;
  };
  const remplacements = {
    '#0f766e': (h) => (ctx) => degrade(ctx, '#38bdf8', 'rgba(45,212,191,.55)', h),
    '#5eead4': (h) => (ctx) => degrade(ctx, '#c4b5fd', 'rgba(167,139,250,.45)', h),
    '#cbd5e1': () => 'rgba(148,163,184,.22)',
  };
  const paletteSecteurs = ['#2dd4bf', '#38bdf8', '#a78bfa', '#f472b6', '#fbbf24', '#34d399', '#60a5fa', '#c084fc', '#fb7185', '#94a3b8'];

  function habiller(config) {
    const horizontal = config.options && config.options.indexAxis === 'y';
    (config.data.datasets || []).forEach((ds) => {
      if (config.type === 'doughnut') {
        ds.backgroundColor = paletteSecteurs;
        ds.borderColor = 'rgba(6,9,18,.9)';
        ds.borderWidth = 3;
        ds.hoverOffset = 14;
        ds.borderRadius = 6;
        return;
      }
      if (config.type === 'line') {
        ds.borderColor = '#5eead4';
        ds.borderWidth = 2.5;
        ds.backgroundColor = (ctx) => degrade(ctx, 'rgba(56,189,248,.35)', 'rgba(56,189,248,0)');
        ds.pointHoverRadius = 5;
        ds.pointHoverBackgroundColor = '#fff';
        return;
      }
      const r = typeof ds.backgroundColor === 'string' && remplacements[ds.backgroundColor.toLowerCase()];
      if (r) ds.backgroundColor = r(horizontal);
      ds.borderRadius = 8;
      ds.borderSkipped = false;
      ds.maxBarThickness = 26;
      ds.hoverBackgroundColor = undefined;
    });
  }

  function dessinerGraphiques() {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = '"Inter", system-ui, sans-serif';
    Chart.defaults.color = '#8d9ab2';
    Chart.defaults.borderColor = 'rgba(255,255,255,.06)';
    Chart.defaults.plugins.legend.labels.boxWidth = 10;
    Chart.defaults.plugins.legend.labels.boxHeight = 10;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.pointStyle = 'rectRounded';
    Chart.defaults.animation.duration = 1400;
    Chart.defaults.animation.easing = 'easeOutQuart';

    document.querySelectorAll('canvas[data-graphique]').forEach((canvas) => {
      let config;
      try {
        config = JSON.parse(canvas.dataset.graphique);
      } catch (e) {
        return;
      }
      const f = formats[canvas.dataset.format || 'montant'];
      config.options = config.options || {};
      habiller(config);
      config.options.responsive = true;
      config.options.maintainAspectRatio = false;
      config.options.interaction = { mode: config.type === 'doughnut' ? 'nearest' : 'index', intersect: false };
      config.options.plugins = config.options.plugins || {};
      config.options.plugins.tooltip = {
        backgroundColor: 'rgba(10,15,29,.92)',
        borderColor: 'rgba(255,255,255,.12)',
        borderWidth: 1,
        padding: 12,
        cornerRadius: 12,
        titleColor: '#fff',
        bodyColor: '#c6d1e3',
        titleFont: { weight: '600' },
        usePointStyle: true,
        boxPadding: 4,
        callbacks: {
          label: (ctx) => {
            const v = ctx.parsed.y !== undefined && ctx.parsed.y !== null
              ? (config.options.indexAxis === 'y' ? ctx.parsed.x : ctx.parsed.y)
              : ctx.parsed;
            const nom = ctx.dataset.label || (config.type === 'doughnut' ? ctx.label : '');
            return ' ' + (nom ? nom + ' : ' : '') + f.info(typeof v === 'number' ? v : 0);
          },
        },
      };
      if (config.type !== 'doughnut') {
        const axeValeur = config.options.indexAxis === 'y' ? 'x' : 'y';
        const axeCategorie = axeValeur === 'y' ? 'x' : 'y';
        config.options.scales = config.options.scales || {};
        config.options.scales[axeValeur] = Object.assign({ beginAtZero: true, ticks: { callback: f.axe }, grid: { color: 'rgba(255,255,255,.055)' }, border: { display: false } }, config.options.scales[axeValeur] || {});
        config.options.scales[axeCategorie] = Object.assign({ grid: { display: false }, border: { display: false } }, config.options.scales[axeCategorie] || {});
      } else {
        config.options.plugins.legend = Object.assign({ labels: { color: '#c6d1e3', padding: 12 } }, config.options.plugins.legend || {});
      }
      new Chart(canvas, config);
    });
  }

  // Chiffres clés : montée progressive de 0 à la valeur affichée (format français conservé)
  function compterKpis() {
    const reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.kpi-valeur').forEach((el) => {
      const texte = el.textContent;
      const m = texte.match(/-?\d[\d\s\u00a0\u202f]*(?:,\d+)?/);
      if (!m || reduit) return;
      const brut = m[0];
      const decimales = brut.includes(',') ? brut.split(',')[1].length : 0;
      const cible = parseFloat(brut.replace(/[\s\u00a0\u202f]/g, '').replace(',', '.'));
      if (!isFinite(cible) || cible === 0) return;
      const fmt = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
      const debut = performance.now();
      const duree = 1300;
      const pas = (t) => {
        const p = Math.min(1, (t - debut) / duree);
        const e = 1 - Math.pow(1 - p, 4);
        el.textContent = p < 1 ? texte.replace(brut, fmt.format(cible * e)) : texte;
        if (p < 1) requestAnimationFrame(pas);
      };
      requestAnimationFrame(pas);
    });
  }

  // Halo lumineux qui suit le pointeur sur les cartes
  document.addEventListener('pointermove', (ev) => {
    const carte = ev.target instanceof Element ? ev.target.closest('.carte, .kpi') : null;
    if (!carte) return;
    const r = carte.getBoundingClientRect();
    carte.style.setProperty('--mx', (ev.clientX - r.left) + 'px');
    carte.style.setProperty('--my', (ev.clientY - r.top) + 'px');
  }, { passive: true });

  // Connexion : un clic sur un compte de démonstration remplit le formulaire
  document.querySelectorAll('[data-remplir]').forEach((ligne) => {
    ligne.addEventListener('click', () => {
      const [login, mdp] = ligne.dataset.remplir.split('|');
      const form = ligne.closest('form');
      form.querySelector('input[name="login"]').value = login;
      form.querySelector('input[name="mot_de_passe"]').value = mdp;
      form.querySelector('button[type="submit"]').focus();
    });
  });

  // Confirmation avant les actions sensibles (sauvegarde, restauration, réinitialisation…)
  document.addEventListener('submit', (ev) => {
    const form = ev.target;
    if (form instanceof HTMLFormElement && form.dataset.confirmer && !window.confirm(form.dataset.confirmer)) {
      ev.preventDefault();
      return;
    }
    // Empêche le double envoi et signale l'attente sur les opérations longues
    const bouton = form.querySelector('button[type="submit"][data-attente]');
    if (bouton) {
      bouton.disabled = true;
      bouton.textContent = bouton.dataset.attente;
    }
  });

  // Champ dépôt visible uniquement pour le rôle Magasinier
  const role = document.querySelector('select[name="role"]');
  const blocDepot = document.querySelector('[data-depot-magasinier]');
  if (role && blocDepot) {
    const maj = () => { blocDepot.hidden = role.value !== 'MAGASINIER'; };
    role.addEventListener('change', maj);
    maj();
  }

  // Lignes de stock : ouvrir le formulaire de seuils
  document.querySelectorAll('[data-ouvrir]').forEach((b) => {
    b.addEventListener('click', () => {
      const cible = document.getElementById(b.dataset.ouvrir);
      if (cible) cible.hidden = !cible.hidden;
    });
  });

  const demarrer = () => { dessinerGraphiques(); compterKpis(); };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', demarrer);
  } else {
    demarrer();
  }
})();
