<?php
$error = $_GET['error'] ?? '';
$registro = $_GET['registro'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | ELECTROCHEPE MOTOS</title>
    <link rel="stylesheet" href="./css/login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        .input-box.warning-orange {
            border: 2px solid #ff9800 !important;
            border-radius: 8px;
            animation: pulseOrange 0.5s ease-in-out;
        }
        @keyframes pulseOrange {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }
        .alert-red-banner {
            background-color: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
</head>

<body>

    <div class="background">
        <div class="login-container">
            <div class="form-section">
                <h1>ELECTROCHEPE MOTOS</h1>
                <h3>INICIE SESIÓN EN EL TALLER</h3>

                <div id="alertBanner" style="display: none;" class="alert-red-banner">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span id="alertMessage">Credenciales inválidas. Verifique sus datos.</span>
                </div>

                <form id="loginForm" action="../controllers/auth/login_controler.php" method="POST">
                    <label>Correo Electrónico</label>
                    <div class="input-box" id="boxEmail">
                        <i class="fa-regular fa-envelope"></i>
                        <input type="email" name="email" id="email" placeholder="ejemplo@correo.com">
                    </div>

                    <label>Contraseña</label>
                    <div class="input-box" id="boxPassword">
                        <i class="fa-solid fa-lock"></i>
                        <input type="password" name="password" id="password" placeholder="********************">
                        <i class="fa-regular fa-eye-slash" id="togglePassword"></i>
                    </div>

                    <button type="submit" id="btnSubmit">INGRESAR</button>
                </form>

                <div class="register">
                    <span>¿No tienes una cuenta de cliente?</span>
                    <a href="register.php">Regístrate aquí</a>
                </div>
            </div>

            <div class="image-section">
                <img src="../public/img/tienda.png" alt="Electrochepe Motos" onerror="this.src='https://images.unsplash.com/photo-1558981403-c5f9899a28bc?w=500&auto=format&fit=crop&q=60'">
                <p>GESTIÓN INTEGRAL DE MOTOCICLETAS</p>
            </div>
        </div>
    </div>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const passwordInput = document.getElementById("password");
        const emailInput = document.getElementById("email");
        const togglePassword = document.getElementById("togglePassword");
        const loginForm = document.getElementById("loginForm");
        const boxEmail = document.getElementById("boxEmail");
        const boxPassword = document.getElementById("boxPassword");
        const alertBanner = document.getElementById("alertBanner");
        const alertMessage = document.getElementById("alertMessage");

        togglePassword.addEventListener("click", () => {
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                togglePassword.classList.remove("fa-eye-slash");
                togglePassword.classList.add("fa-eye");
            } else {
                passwordInput.type = "password";
                togglePassword.classList.remove("fa-eye");
                togglePassword.classList.add("fa-eye-slash");
            }
        });

        // U.H.01: Validación de campos vacíos en naranja antes de enviar
        loginForm.addEventListener("submit", function(e) {
            let hasEmpty = false;
            boxEmail.classList.remove("warning-orange");
            boxPassword.classList.remove("warning-orange");
            alertBanner.style.display = "none";

            if (!emailInput.value.trim()) {
                boxEmail.classList.add("warning-orange");
                hasEmpty = true;
            }

            if (!passwordInput.value) {
                boxPassword.classList.add("warning-orange");
                hasEmpty = true;
            }

            if (hasEmpty) {
                e.preventDefault();
                return false;
            }

            // AJAX login request for JWT token storing
            e.preventDefault();
            const formData = new FormData(loginForm);
            
            fetch(loginForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Guarda token JWT en localStorage
                    if (data.token) {
                        localStorage.setItem('jwt_token', data.token);
                    }
                    window.location.href = data.redirect;
                } else {
                    // Alerta roja genérica
                    alertMessage.textContent = data.message || "Credenciales incorrectas.";
                    alertBanner.style.display = "flex";
                }
            })
            .catch(err => {
                loginForm.submit();
            });
        });
    </script>
</body>
</html>