<?php
// ════════════════════════════════════════
// DDS — Login Page
// ════════════════════════════════════════
require_once 'auth.php';

// If already logged in, redirect to appropriate dashboard
$user = sessionUser();
if ($user) {
    if ($user['role'] === 'admin')           { header('Location: admin.php');           exit; }
    if ($user['role'] === 'stock')           { header('Location: stock-dashboard.php'); exit; }
    if ($user['role'] === 'inspecteur')      { header('Location: inspecteur.php');      exit; }
    if ($user['role'] === 'transporteur')    { header('Location: transporteur.php');    exit; }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DDS — Connexion</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #0B1F3A 0%, #0d2847 40%, #1a3a6b 70%, #1E5FA8 100%);
    position: relative;
    overflow: hidden;
  }

  /* Decorative background shapes */
  body::before {
    content: '';
    position: absolute;
    width: 600px; height: 600px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(30,95,168,0.18) 0%, transparent 70%);
    top: -150px; right: -150px;
    pointer-events: none;
  }
  body::after {
    content: '';
    position: absolute;
    width: 400px; height: 400px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(30,95,168,0.12) 0%, transparent 70%);
    bottom: -100px; left: -100px;
    pointer-events: none;
  }

  .login-card {
    background: #fff;
    border-radius: 24px;
    padding: 48px 44px 40px;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 32px 80px rgba(0,0,0,0.35), 0 0 0 1px rgba(255,255,255,0.05);
    position: relative;
    z-index: 1;
    animation: slideUp 0.5s cubic-bezier(0.16,1,0.3,1) both;
  }

  @keyframes slideUp {
    from { opacity: 0; transform: translateY(30px); }
    to   { opacity: 1; transform: translateY(0); }
  }

  .logo-wrap {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 32px;
  }

  .logo-icon {
    width: 52px; height: 52px;
    border-radius: 14px;
    background: linear-gradient(135deg, #0B1F3A, #1E5FA8);
    color: #fff;
    font-size: 18px;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    letter-spacing: 1px;
    flex-shrink: 0;
    box-shadow: 0 4px 16px rgba(30,95,168,0.35);
  }

  .logo-text .brand {
    font-size: 22px;
    font-weight: 800;
    color: #0B1F3A;
    line-height: 1.1;
  }

  .logo-text .tagline {
    font-size: 12px;
    color: #64748b;
    font-weight: 400;
    margin-top: 2px;
  }

  .login-title {
    font-size: 26px;
    font-weight: 800;
    color: #0B1F3A;
    margin-bottom: 6px;
  }

  .login-sub {
    font-size: 14px;
    color: #64748b;
    margin-bottom: 32px;
    font-weight: 400;
  }

  .field {
    margin-bottom: 18px;
  }

  .field label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 7px;
  }

  .field input {
    width: 100%;
    padding: 13px 16px;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    font-size: 14px;
    font-family: inherit;
    color: #111827;
    background: #f9fafb;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    outline: none;
  }

  .field input:focus {
    border-color: #1E5FA8;
    background: #fff;
    box-shadow: 0 0 0 4px rgba(30,95,168,0.1);
  }

  .field input::placeholder { color: #9ca3af; }

  .error-box {
    background: #fef2f2;
    border: 1.5px solid #fca5a5;
    color: #dc2626;
    border-radius: 10px;
    padding: 12px 16px;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 18px;
    display: none;
    align-items: center;
    gap: 8px;
  }
  .error-box.visible { display: flex; }

  .btn-login {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #0B1F3A, #1E5FA8);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    transition: opacity 0.2s, transform 0.15s, box-shadow 0.2s;
    box-shadow: 0 4px 16px rgba(30,95,168,0.35);
    margin-top: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
  }

  .btn-login:hover:not(:disabled) {
    opacity: 0.92;
    box-shadow: 0 6px 24px rgba(30,95,168,0.45);
    transform: translateY(-1px);
  }

  .btn-login:active:not(:disabled) { transform: translateY(0); }

  .btn-login:disabled {
    opacity: 0.65;
    cursor: not-allowed;
  }

  .spinner {
    width: 18px; height: 18px;
    border: 2.5px solid rgba(255,255,255,0.4);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
    display: none;
  }
  @keyframes spin { to { transform: rotate(360deg); } }

  .footer-note {
    text-align: center;
    margin-top: 28px;
    font-size: 12px;
    color: #94a3b8;
  }

  .bg-dots {
    position: absolute;
    inset: 0;
    background-image: radial-gradient(rgba(255,255,255,0.06) 1px, transparent 1px);
    background-size: 28px 28px;
    pointer-events: none;
  }
</style>
</head>
<body>
<div class="bg-dots"></div>

<div class="login-card">
  <div class="logo-wrap">
    <div class="logo-icon">DDS</div>
    <div class="logo-text">
      <div class="brand">DDS Company</div>
      <div class="tagline">Gestion de Stock &amp; Clients</div>
    </div>
  </div>

  <div class="login-title">Connexion</div>
  <div class="login-sub">Accédez à votre espace de travail DDS</div>

  <div class="error-box" id="error-box">
    <span>⚠️</span>
    <span id="error-msg">Identifiants incorrects</span>
  </div>

  <div class="field">
    <label for="username">Nom d'utilisateur</label>
    <input type="text" id="username" placeholder="Entrez votre identifiant" autocomplete="username" autofocus>
  </div>

  <div class="field">
    <label for="password">Mot de passe</label>
    <input type="password" id="password" placeholder="••••••••" autocomplete="current-password">
  </div>

  <button class="btn-login" id="login-btn" onclick="doLogin()">
    <div class="spinner" id="spinner"></div>
    <span id="btn-text">Se connecter</span>
  </button>

  <div class="footer-note">DDS Company &copy; <?= date('Y') ?> &mdash; Accès réservé au personnel autorisé</div>
</div>

<script>
  // Allow Enter key to submit
  document.addEventListener('keydown', e => {
    if (e.key === 'Enter') doLogin();
  });

  async function doLogin() {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;

    if (!username || !password) {
      showError('Veuillez remplir tous les champs.');
      return;
    }

    const btn     = document.getElementById('login-btn');
    const spinner = document.getElementById('spinner');
    const btnText = document.getElementById('btn-text');

    btn.disabled     = true;
    spinner.style.display = 'block';
    btnText.textContent   = 'Connexion...';
    hideError();

    try {
      const res  = await fetch('api.php?action=login', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ username, password }),
      });
      const data = await res.json();

      if (data.success) {
        btnText.textContent = '✓ Connecté!';
        // Redirect based on role
        const redirects = {
          admin:        'admin.php',
          stock:        'stock-dashboard.php',
          inspecteur:   'inspecteur.php',
          transporteur: 'transporteur.php',
        };
        setTimeout(() => {
          window.location.href = redirects[data.role] || 'admin.php';
        }, 400);
      } else {
        showError(data.error || 'Identifiants incorrects.');
        btn.disabled = false;
        spinner.style.display = 'none';
        btnText.textContent   = 'Se connecter';
      }
    } catch (e) {
      showError('Erreur de connexion au serveur. Vérifiez XAMPP.');
      btn.disabled = false;
      spinner.style.display = 'none';
      btnText.textContent   = 'Se connecter';
    }
  }

  function showError(msg) {
    document.getElementById('error-msg').textContent = msg;
    document.getElementById('error-box').classList.add('visible');
  }
  function hideError() {
    document.getElementById('error-box').classList.remove('visible');
  }
</script>
</body>
</html>
