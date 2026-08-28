/**
 * Selector de Tema Visual (U.H.04)
 * ELECTROCHEPE MOTOS
 */

(function () {
    const THEMES = ['oscuro', 'twilight', 'claro', 'sistema'];

    function applyTheme(themeName) {
        if (!THEMES.includes(themeName)) {
            themeName = 'oscuro';
        }
        
        document.body.classList.remove('theme-oscuro', 'theme-twilight', 'theme-claro', 'theme-sistema');
        document.body.classList.add(`theme-${themeName}`);

        localStorage.setItem('electrochepe_theme', themeName);

        // Guardar preferencia en backend si el usuario está autenticado
        const formData = new FormData();
        formData.append('tema', themeName);
        fetch('../../controllers/guardar_tema.php', {
            method: 'POST',
            body: formData
        }).catch(() => {});
    }

    document.addEventListener('DOMContentLoaded', () => {
        const savedTheme = localStorage.getItem('electrochepe_theme') || 'oscuro';
        applyTheme(savedTheme);

        const themeSelector = document.getElementById('themeSelector');
        if (themeSelector) {
            themeSelector.value = savedTheme;
            themeSelector.addEventListener('change', (e) => {
                applyTheme(e.target.value);
            });
        }
    });

    window.electrochepeSetTheme = applyTheme;
})();
