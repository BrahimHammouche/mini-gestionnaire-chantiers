/**
 * J4R - Mini Gestionnaire de Chantiers
 * Gestion du passage d'un chantier au statut "Terminé" via AJAX (fetch),
 * sans rechargement de page.
 */
document.addEventListener('DOMContentLoaded', () => {
    const alertZone = document.getElementById('alert-zone');

    document.querySelectorAll('.btn-terminer').forEach((button) => {
        button.addEventListener('click', () => onTerminerClick(button));
    });

    /**
     * @param {HTMLButtonElement} button
     */
    async function onTerminerClick(button) {
        const chantierId = button.dataset.id;
        const row = document.getElementById(`chantier-row-${chantierId}`);

        if (!chantierId || !row) {
            showAlert('danger', 'Impossible d\'identifier le chantier concerné.');
            return;
        }

        const originalLabel = button.innerHTML;
        setButtonLoading(button, true);

        try {
            const response = await fetch(`/chantier/${chantierId}/terminer`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            // Le serveur peut répondre en JSON même en cas d'erreur métier (400/404/500).
            let data;
            try {
                data = await response.json();
            } catch (parseError) {
                throw new Error('Réponse du serveur illisible (format inattendu).');
            }

            if (!response.ok || !data.success) {
                throw new Error(data.message || `Erreur serveur (code ${response.status}).`);
            }

            updateRowStatus(row, button, data);
            showAlert('success', data.message || 'Statut mis à jour avec succès.');
        } catch (error) {
            // Erreur réseau (serveur injoignable) ou erreur métier remontée ci-dessus.
            console.error('Erreur lors de la mise à jour du statut :', error);
            showAlert('danger', error.message || 'Une erreur est survenue, veuillez réessayer.');
            setButtonLoading(button, false, originalLabel);
        }
    }

    /**
     * Met à jour la ligne du tableau (badge de statut + bouton) sans recharger la page.
     */
    function updateRowStatus(row, button, data) {
        const badge = row.querySelector('.statut-badge');
        if (badge) {
            badge.textContent = data.statutLabel;
            badge.classList.remove('text-bg-secondary', 'text-bg-warning');
            badge.classList.add('text-bg-success');
        }

        button.innerHTML = '✅ Terminé';
        button.disabled = true;
        button.classList.remove('btn-outline-success');
        button.classList.add('btn-success');
    }

    function setButtonLoading(button, isLoading, restoreLabel) {
        if (isLoading) {
            button.disabled = true;
            button.dataset.originalLabel = button.innerHTML;
            button.innerHTML = `
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Mise à jour...
            `;
        } else {
            button.disabled = false;
            button.innerHTML = restoreLabel || button.dataset.originalLabel || 'Marquer comme terminé';
        }
    }

    /**
     * Affiche une alerte Bootstrap temporaire en haut de la liste.
     */
    function showAlert(type, message) {
        if (!alertZone) {
            return;
        }

        const alertEl = document.createElement('div');
        alertEl.className = `alert alert-${type} alert-dismissible fade show`;
        alertEl.setAttribute('role', 'alert');
        alertEl.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        `;

        alertZone.appendChild(alertEl);

        // Auto-disparition après 5 secondes.
        setTimeout(() => {
            alertEl.classList.remove('show');
            setTimeout(() => alertEl.remove(), 300);
        }, 5000);
    }
});
