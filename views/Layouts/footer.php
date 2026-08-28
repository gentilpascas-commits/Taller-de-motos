<!-- Footer Global ELECTROCHEPE MOTOS -->
<footer style="padding: 20px; text-align: center; color: var(--text-muted, #8b949e); font-size: 13px; border-top: 1px solid var(--border-color, #1e2638); margin-top: 40px;">
    <p>© 2026 ELECTROCHEPE MOTOS | Taller Especializado de Motocicletas</p>
</footer>

<!-- Scripts globales -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../scrits/temas.js"></script>
<script src="../../scrits/inactividad.js"></script>

<!-- Auto-desaparición suave de mensajes de alerta y confirmación -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert-auto-dismiss');
    alerts.forEach(function(alertBox) {
        if (alertBox) {
            setTimeout(function() {
                alertBox.style.transition = 'opacity 0.6s ease, transform 0.6s ease, max-height 0.6s ease, margin 0.6s ease, padding 0.6s ease';
                alertBox.style.opacity = '0';
                alertBox.style.transform = 'translateY(-10px)';
                setTimeout(function() {
                    alertBox.style.display = 'none';
                }, 600);
            }, 3500);
        }
    });
});
</script>
</body>
</html>
