// Konfigurasi autentikasi
const AUTH_CONFIG = {
    username: 'kelompok3',
    password: '1234',
    sessionKey: 'kelompok3_authenticated'
};

// Cek apakah sudah login
function isAuthenticated() {
    return sessionStorage.getItem(AUTH_CONFIG.sessionKey) === 'true';
}

// Proses login
function login(username, password) {
    if (username === AUTH_CONFIG.username && password === AUTH_CONFIG.password) {
        sessionStorage.setItem(AUTH_CONFIG.sessionKey, 'true');
        return true;
    }
    return false;
}

// Logout
function logout() {
    sessionStorage.removeItem(AUTH_CONFIG.sessionKey);
    window.location.reload();
}

// Tampilkan form login
function showLoginForm() {
    const loginHTML = `
        <div style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); display: flex; justify-content: center; align-items: center; z-index: 9999;">
            <div style="background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); max-width: 400px; width: 90%;">
                <h2 style="text-align: center; color: #333; margin-bottom: 10px;">🔐 Login</h2>
                <p style="text-align: center; color: #666; margin-bottom: 30px; font-size: 14px;">Silakan login untuk mengakses halaman</p>
                
                <form id="loginForm" onsubmit="handleLogin(event)">
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">Username:</label>
                        <input type="text" id="username" required 
                               style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;"
                               placeholder="Masukkan username">
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">Password:</label>
                        <input type="password" id="password" required 
                               style="width: 100%; padding: 12px; border: 2px solid #ddd; border-radius: 5px; font-size: 14px; box-sizing: border-box;"
                               placeholder="Masukkan password">
                    </div>
                    
                    <div id="errorMessage" style="display: none; background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 14px; text-align: center;">
                        Username atau password salah!
                    </div>
                    
                    <button type="submit" 
                            style="width: 100%; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: 600; cursor: pointer; transition: transform 0.2s;">
                        🔓 Login
                    </button>
                </form>
                
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('afterbegin', loginHTML);
    document.getElementById('username').focus();
}

// Handle form login
function handleLogin(event) {
    event.preventDefault();

    const username = document.getElementById('username').value;
    const password = document.getElementById('password').value;
    const errorMessage = document.getElementById('errorMessage');

    if (login(username, password)) {
        window.location.reload();
    } else {
        errorMessage.style.display = 'block';
        document.getElementById('password').value = '';
        document.getElementById('username').focus();

        // Shake animation
        const form = document.getElementById('loginForm');
        form.style.animation = 'shake 0.5s';
        setTimeout(() => {
            form.style.animation = '';
        }, 500);
    }
}

// Tambahkan tombol logout
function addLogoutButton() {
    const logoutBtn = document.createElement('div');
    logoutBtn.innerHTML = `
        <button onclick="logout()" 
                style="position: fixed; top: 20px; right: 20px; padding: 10px 20px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.2); transition: all 0.3s;"
                onmouseover="this.style.background='#c82333'" 
                onmouseout="this.style.background='#dc3545'">
            🚪 Logout
        </button>
    `;
    document.body.appendChild(logoutBtn);
}

// CSS untuk animasi shake
const style = document.createElement('style');
style.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
        20%, 40%, 60%, 80% { transform: translateX(10px); }
    }
`;
document.head.appendChild(style);

// Inisialisasi saat halaman dimuat
document.addEventListener('DOMContentLoaded', function () {
    if (!isAuthenticated()) {
        // Sembunyikan konten utama
        document.body.style.overflow = 'hidden';
        showLoginForm();
    } else {
        // Tampilkan tombol logout
        addLogoutButton();
    }
});
