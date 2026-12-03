const container = document.getElementById('install-app');
const button = document.getElementById('install-app-button');
const message = document.getElementById('install-app-message');

if (container && button && message) {
    let installPrompt = null;
    const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const ios = /iPad|iPhone|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

    function showMessage(text) {
        message.textContent = text;
        message.hidden = false;
        button.setAttribute('aria-expanded', 'true');
    }

    container.hidden = standalone;

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt = event;
    });

    window.addEventListener('appinstalled', () => {
        installPrompt = null;
        container.hidden = true;
    });

    button.addEventListener('click', async () => {
        if (!window.isSecureContext) {
            showMessage('การติดตั้งต้องใช้ HTTPS ที่มีใบรับรองเชื่อถือได้ กรุณาเปิดเว็บไซต์ผ่านโดเมนที่ปลอดภัย');
            return;
        }

        if (installPrompt) {
            const prompt = installPrompt;
            installPrompt = null;
            try {
                await prompt.prompt();
                const choice = await prompt.userChoice;
                if (choice.outcome === 'dismissed') {
                    showMessage('ยังไม่ได้ติดตั้ง สามารถใช้เมนูเบราว์เซอร์เพื่อเพิ่มลงหน้าจอหลักได้');
                }
            } catch (error) {
                console.error('App installation failed:', error);
                showMessage('เปิดหน้าติดตั้งไม่สำเร็จ กรุณาใช้เมนูเบราว์เซอร์เพื่อเพิ่มลงหน้าจอหลัก');
            }
            return;
        }

        showMessage(ios
            ? 'เปิดหน้านี้ใน Safari แตะปุ่มแชร์ แล้วเลือก “เพิ่มไปยังหน้าจอโฮม” จากนั้นแตะ “เพิ่ม”'
            : 'เปิดเมนูเบราว์เซอร์ ⋮ แล้วเลือก “ติดตั้งแอป” หรือ “เพิ่มลงในหน้าจอหลัก” หากไม่มีตัวเลือก ให้ลองเปิดด้วย Chrome');
    });
}
