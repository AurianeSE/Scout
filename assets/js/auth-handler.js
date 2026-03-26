document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const alertBox = document.getElementById('alert-box');
    const btn = document.getElementById('loginBtn');
    const btnText = btn.querySelector('.btn-text');
    const loader = btn.querySelector('.loader');

    // Reset alert
    alertBox.classList.add('hidden');
    btn.disabled = true;
    btnText.innerText = "Vérification...";
    loader.classList.remove('hidden');

    try {
        const response = await fetch('./backup/auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });

        const data = await response.json();

        if (data.status === 'success') {
            // Stockage du token
            localStorage.setItem('user_token', data.token);
            
            // Message de bienvenue "Chic"
            alertBox.innerText = `Bienvenue, ${data.user.username} !`;
            alertBox.className = "alert success";
            alertBox.classList.remove('hidden');

            // Redirection après 1.5 seconde
            setTimeout(() => {
                window.location.href = 'dashboard.html';
            }, 1500);

        } else {
            alertBox.innerText = data.message;
            alertBox.className = "alert error";
            alertBox.classList.remove('hidden');
            btn.disabled = false;
            btn.innerText = "Se connecter";
        }
    } catch (error) {
        alertBox.innerText = "Erreur de connexion au serveur.";
        alertBox.className = "alert error";
        alertBox.classList.remove('hidden');
        btn.disabled = false;
        btn.innerText = "Se connecter";
    }
});