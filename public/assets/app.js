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

  function dessinerGraphiques() {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#6b7280';
    Chart.defaults.plugins.legend.labels.boxWidth = 12;

    document.querySelectorAll('canvas[data-graphique]').forEach((canvas) => {
      let config;
      try {
        config = JSON.parse(canvas.dataset.graphique);
      } catch (e) {
        return;
      }
      const f = formats[canvas.dataset.format || 'montant'];
      config.options = config.options || {};
      config.options.responsive = true;
      config.options.maintainAspectRatio = false;
      config.options.plugins = config.options.plugins || {};
      config.options.plugins.tooltip = {
        callbacks: {
          label: (ctx) => {
            const v = ctx.parsed.y !== undefined && ctx.parsed.y !== null ? ctx.parsed.y : ctx.parsed;
            return (ctx.dataset.label ? ctx.dataset.label + ' : ' : '') + f.info(typeof v === 'number' ? v : 0);
          },
        },
      };
      if (config.type !== 'doughnut') {
        config.options.scales = config.options.scales || {};
        config.options.scales.y = Object.assign({ beginAtZero: true, ticks: { callback: f.axe }, grid: { color: '#eef0f3' } }, config.options.scales.y || {});
        config.options.scales.x = Object.assign({ grid: { display: false } }, config.options.scales.x || {});
      }
      new Chart(canvas, config);
    });
  }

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

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', dessinerGraphiques);
  } else {
    dessinerGraphiques();
  }
})();
