/**
 * Control de Cierre de Sesión por Inactividad (U.H.03)
 * ELECTROCHEPE MOTOS
 */

(function () {
    const INACTIVITY_LIMIT_MS = 4.5 * 60 * 1000; // 4 minutos 30 segundos
    const COUNTDOWN_SECONDS = 30; // 30 segundos de aviso

    let inactivityTimer = null;
    let countdownInterval = null;
    let secondsLeft = COUNTDOWN_SECONDS;

    // Crear dinámicamente el modal de advertencia de inactividad si no existe
    function injectInactivityModal() {
        if (document.getElementById('inactivityModal')) return;

        const modalHtml = `
        <div id="inactivityModal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.7); z-index:99999; align-items:center; justify-content:center; backdrop-filter:blur(4px);">
            <div style="background:#1e1b2e; color:#ffffff; padding:30px; border-radius:12px; width:90%; max-width:420px; text-align:center; box-shadow:0 10px 25px rgba(0,0,0,0.5); border:1px solid #332d4b;">
                <div style="font-size:48px; color:#ff9800; margin-bottom:15px;">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <h3 style="margin:0 0 10px 0; font-size:20px;">¿Sigues ahí?</h3>
                <p style="color:#b3b0c2; font-size:14px; margin-bottom:20px;">
                    Tu sesión se cerrará automáticamente por inactividad en:
                </p>
                <div id="inactivityCountdown" style="font-size:36px; font-weight:bold; color:#ff4d4d; margin-bottom:25px;">
                    00:30
                </div>
                <button id="btnExtendSession" style="background:linear-gradient(135deg, #6f2dbd 0%, #b5179e 100%); color:#fff; border:none; padding:12px 24px; border-radius:8px; font-weight:bold; font-size:15px; cursor:pointer; width:100%; transition:transform 0.2s;">
                    Extender Sesión
                </button>
            </div>
        </div>
        `;
        document.body.insertAdjacentHTML('beforeend', modalHtml);

        document.getElementById('btnExtendSession').addEventListener('click', extendSession);
    }

    function startInactivityTimer() {
        clearTimeout(inactivityTimer);
        clearInterval(countdownInterval);

        const modal = document.getElementById('inactivityModal');
        if (modal) modal.style.display = 'none';

        inactivityTimer = setTimeout(showWarningModal, INACTIVITY_LIMIT_MS);
    }

    function showWarningModal() {
        injectInactivityModal();
        const modal = document.getElementById('inactivityModal');
        const countdownEl = document.getElementById('inactivityCountdown');
        
        modal.style.display = 'flex';
        secondsLeft = COUNTDOWN_SECONDS;
        countdownEl.textContent = `00:${secondsLeft < 10 ? '0' : ''}${secondsLeft}`;

        clearInterval(countdownInterval);
        countdownInterval = setInterval(() => {
            secondsLeft--;
            if (secondsLeft <= 0) {
                clearInterval(countdownInterval);
                logoutDueToInactivity();
            } else {
                countdownEl.textContent = `00:${secondsLeft < 10 ? '0' : ''}${secondsLeft}`;
            }
        }, 1000);
    }

    function extendSession() {
        clearInterval(countdownInterval);
        const modal = document.getElementById('inactivityModal');
        if (modal) modal.style.display = 'none';

        // Notificar al backend o refrescar timer
        fetch('/controllers/auth/session_ping.php', { method: 'POST' }).catch(() => {});
        startInactivityTimer();
    }

    function logoutDueToInactivity() {
        localStorage.removeItem('jwt_token');
        window.location.href = '../../controllers/auth/logout.php?reason=inactividad';
    }

    // Escuchar interacciones del usuario
    const activityEvents = ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'];
    activityEvents.forEach(event => {
        window.addEventListener(event, () => {
            // Solo reiniciar si el modal NO está visible actualmente
            const modal = document.getElementById('inactivityModal');
            if (!modal || modal.style.display === 'none') {
                startInactivityTimer();
            }
        }, { passive: true });
    });

    document.addEventListener('DOMContentLoaded', () => {
        injectInactivityModal();
        startInactivityTimer();
    });
})();
