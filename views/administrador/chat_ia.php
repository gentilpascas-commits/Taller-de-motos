<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../login.php");
    exit();
}

require_once __DIR__ . '/../../models/ai_chat_model.php';

$chatModel = new AIChatModel();
$userId = $_SESSION['id_usuario'];
$historial = $chatModel->obtenerHistorial($userId);

require_once __DIR__ . '/../Layouts/header.php';
?>

<div style="display: flex;">
    <?php require_once __DIR__ . '/../Layouts/sidebar.php'; ?>

    <main class="main-content" style="flex: 1; padding: 35px;">
        <div style="margin-bottom: 25px;">
            <h1 style="margin: 0; font-size: 28px; color: var(--text-main);"><i class="fa-solid fa-robot" style="color: var(--accent);"></i> Asistente Técnico IA del Taller</h1>
            <p style="color: var(--text-muted); font-size: 14px;">Diagnóstico de fallas mecánicas y eléctricas para motocicletas de alta gama</p>
        </div>

        <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; height: 600px; display: flex; flex-direction: column; overflow: hidden; box-shadow: var(--card-shadow);">
            <!-- Chat Messages Box -->
            <div id="chatBox" style="flex: 1; padding: 25px; overflow-y: auto; display: flex; flex-direction: column; gap: 16px;">
                <?php if (empty($historial)): ?>
                    <div id="emptyPrompt" style="text-align: center; margin: auto; max-width: 500px; color: var(--text-muted);">
                        <i class="fa-solid fa-microchip" style="font-size: 54px; color: var(--accent); margin-bottom: 16px;"></i>
                        <h3 style="color: var(--text-main); margin-bottom: 8px;">¿En qué falla de motocicleta necesitas ayuda?</h3>
                        <p style="font-size: 13px;">Ejemplos: "La moto no enciende en frío", "Humo blanco en el escape", "Líquido de frenos contaminado en sistema ABS".</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($historial as $msg): ?>
                        <div style="align-self: flex-end; background: var(--accent-gradient); color: #000; padding: 12px 18px; border-radius: 16px 16px 2px 16px; max-width: 75%; font-weight: 600; font-size: 14px;">
                            <?= htmlspecialchars($msg['mensaje_usuario']) ?>
                        </div>
                        <div style="align-self: flex-start; background: var(--input-bg); border: 1px solid var(--border-color); color: var(--text-main); padding: 16px 20px; border-radius: 16px 16px 16px 2px; max-width: 80%; font-size: 14px; line-height: 1.6;">
                            <i class="fa-solid fa-robot" style="color: var(--accent); margin-right: 8px;"></i>
                            <?= nl2br(htmlspecialchars($msg['respuesta_ia'])) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Input Box -->
            <div style="padding: 20px; background: var(--bg-header); border-top: 1px solid var(--border-color); display: flex; gap: 12px; align-items: center;">
                <input type="text" id="chatInput" placeholder="Escribe tu consulta técnica sobre motocicletas..." style="flex: 1; padding: 14px 20px; font-size: 14px; border-radius: 12px;" onkeypress="if(event.key==='Enter') enviarMensajeIA()">
                <button onclick="enviarMensajeIA()" id="btnSend" class="btn-electric" style="padding: 14px 24px;">
                    <i class="fa-solid fa-paper-plane"></i> Enviar
                </button>
            </div>
        </div>
    </main>
</div>

<script>
function enviarMensajeIA() {
    const input = document.getElementById('chatInput');
    const msg = input.value.trim();
    if (!msg) return;

    const chatBox = document.getElementById('chatBox');
    const emptyPrompt = document.getElementById('emptyPrompt');
    if (emptyPrompt) emptyPrompt.style.display = 'none';

    // Agrega mensaje del usuario al chat UI
    const userDiv = document.createElement('div');
    userDiv.style.cssText = "align-self: flex-end; background: var(--accent-gradient); color: #000; padding: 12px 18px; border-radius: 16px 16px 2px 16px; max-width: 75%; font-weight: 600; font-size: 14px;";
    userDiv.textContent = msg;
    chatBox.appendChild(userDiv);

    input.value = '';
    chatBox.scrollTop = chatBox.scrollHeight;

    // Loading indicator
    const aiDiv = document.createElement('div');
    aiDiv.style.cssText = "align-self: flex-start; background: var(--input-bg); border: 1px solid var(--border-color); color: var(--text-main); padding: 16px 20px; border-radius: 16px 16px 16px 2px; max-width: 80%; font-size: 14px;";
    aiDiv.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="color: var(--accent); margin-right: 8px;"></i> Analizando diagnóstico técnico...';
    chatBox.appendChild(aiDiv);
    chatBox.scrollTop = chatBox.scrollHeight;

    const formData = new FormData();
    formData.append('mensaje', msg);

    fetch('../../controllers/ai_chat_controller.php?action=enviar', {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success && data.respuesta) {
            aiDiv.innerHTML = '<i class="fa-solid fa-robot" style="color: var(--accent); margin-right: 8px;"></i> ' + data.respuesta.replace(/\n/g, '<br>');
        } else {
            aiDiv.innerHTML = '<i class="fa-solid fa-robot" style="color: var(--accent); margin-right: 8px;"></i> ' + (data.respuesta || data.message || "Diagnóstico completado.");
        }
        chatBox.scrollTop = chatBox.scrollHeight;
    })
    .catch(err => {
        aiDiv.innerHTML = '<i class="fa-solid fa-triangle-exclamation" style="color: #ff3366;"></i> Error de comunicación con el servicio IA.';
    });
}
</script>

<?php require_once __DIR__ . '/../Layouts/footer.php'; ?>
