<?php
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Cliente | ELECTROCHEPE MOTOS</title>
    <link rel="stylesheet" href="./css/register.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        .input-box.warning-orange {
            border: 2px solid #ff9800 !important;
            border-radius: 8px;
        }
        .billing-section-title {
            grid-column: 1 / -1;
            font-size: 14px;
            font-weight: 700;
            color: #6f2dbd;
            margin-top: 10px;
            margin-bottom: -5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
    </style>
</head>

<body>

    <div class="register-container">
        <div class="form-section">
            <h1>ELECTROCHEPE MOTOS</h1>     
            <h3>REGISTRO DE NUEVO CLIENTE</h3>

            <form id="registerForm" action="../controllers/auth/register_controller.php" method="POST">
                <div class="form-grid">
                    <div class="billing-section-title">Información de Cuenta</div>

                    <div class="form-group">
                        <label>Nombre Completo *</label>
                        <div class="input-box" id="boxNombre">
                            <i class="fa-solid fa-user"></i>
                            <input type="text" name="nombre" id="nombre" placeholder="Ej: Juan Rodríguez">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Correo Electrónico *</label>
                        <div class="input-box" id="boxEmail">
                            <i class="fa-regular fa-envelope"></i>
                            <input type="email" name="email" id="email" placeholder="ejemplo@correo.com">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Contraseña *</label>
                        <div class="input-box" id="boxPassword">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="password" id="password" placeholder="********">
                            <i class="fa-regular fa-eye-slash" id="togglePassword"></i>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Confirmar contraseña *</label>
                        <div class="input-box" id="boxConfirmar">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" name="confirmar" id="confirmPassword" placeholder="********">
                            <i class="fa-regular fa-eye-slash" id="toggleConfirmPassword"></i>
                        </div>
                    </div>

                    <div class="billing-section-title">Datos de Contacto y Facturación (Obligatorios)</div>

                    <div class="form-group">
                        <label>NIT / C.C. *</label>
                        <div class="input-box" id="boxNit">
                            <i class="fa-solid fa-id-card"></i>
                            <input type="text" name="nit_cc" id="nit_cc" placeholder="Ej: 1098765432">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Teléfono de Contacto *</label>
                        <div class="input-box" id="boxTelefono">
                            <i class="fa-solid fa-phone"></i>
                            <input type="text" name="telefono" id="telefono" placeholder="Ej: 3001234567">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Dirección de Facturación *</label>
                        <div class="input-box" id="boxDireccion">
                            <i class="fa-solid fa-location-dot"></i>
                            <input type="text" name="direccion" id="direccion" placeholder="Ej: Calle 10 # 5-20">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Ciudad *</label>
                        <div class="input-box" id="boxCiudad">
                            <i class="fa-solid fa-city"></i>
                            <input type="text" name="ciudad" id="ciudad" placeholder="Ej: Bogotá">
                        </div>
                    </div>
                </div>

                <button type="submit" id="btnRegister">CREAR CUENTA Y ENTRAR</button>
            </form>

            <div class="login-link">
                <span>¿Ya tienes una cuenta?</span>
                <a href="login.php">Inicia sesión</a>
            </div>
        </div>

        <div class="image-section">
            <img src="../public/img/tienda.png" alt="Electrochepe Motos" onerror="this.src='https://images.unsplash.com/photo-1558981403-c5f9899a28bc?w=500&auto=format&fit=crop&q=60'">
            <p>BIENVENIDO A NUESTRO TALLER</p>
        </div>
    </div>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function toggle(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            icon.addEventListener("click", () => {
                if (input.type === "password") {
                    input.type = "text";
                    icon.classList.replace("fa-eye-slash", "fa-eye");
                } else {
                    input.type = "password";
                    icon.classList.replace("fa-eye", "fa-eye-slash");
                }
            });
        }
        toggle("password", "togglePassword");
        toggle("confirmPassword", "toggleConfirmPassword");

        const registerForm = document.getElementById("registerForm");
        registerForm.addEventListener("submit", function(e) {
            const requiredFields = [
                { id: "nombre", box: "boxNombre" },
                { id: "email", box: "boxEmail" },
                { id: "password", box: "boxPassword" },
                { id: "confirmPassword", box: "boxConfirmar" },
                { id: "nit_cc", box: "boxNit" },
                { id: "telefono", box: "boxTelefono" },
                { id: "direccion", box: "boxDireccion" },
                { id: "ciudad", box: "boxCiudad" }
            ];

            let hasEmpty = false;
            requiredFields.forEach(f => {
                const el = document.getElementById(f.id);
                const boxEl = document.getElementById(f.box);
                boxEl.classList.remove("warning-orange");
                if (!el.value.trim()) {
                    boxEl.classList.add("warning-orange");
                    hasEmpty = true;
                }
            });

            if (hasEmpty) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Datos de Facturación Requeridos',
                    text: 'Todos los campos son obligatorios (incluyendo NIT/C.C., teléfono, dirección y ciudad).',
                    confirmButtonColor: '#ff9800'
                });
                return false;
            }

            // AJAX submit for auto login
            e.preventDefault();
            const formData = new FormData(registerForm);
            fetch(registerForm.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (data.token) {
                        localStorage.setItem('jwt_token', data.token);
                    }
                    Swal.fire({
                        icon: 'success',
                        title: '¡Registro Exitoso!',
                        text: 'Tu cuenta ha sido creada. Iniciando sesión...',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = data.redirect;
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error de Registro',
                        text: data.message || 'No se pudo completar el registro.',
                        confirmButtonColor: '#d33'
                    });
                }
            })
            .catch(() => {
                registerForm.submit();
            });
        });
    </script>
</body>
</html>