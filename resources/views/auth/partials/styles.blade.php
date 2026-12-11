<style>
    .login-wrap { min-height: 100vh; display: grid; grid-template-columns: 1.05fr 1fr; }
    .login-brand { background: linear-gradient(150deg, #8e1313 0%, #b71c1c 45%, #e53935 100%); color: #fff; padding: 3rem; display: flex; flex-direction: column; justify-content: space-between; position: relative; overflow: hidden; }
    .login-brand::before { content: ''; position: absolute; width: 420px; height: 420px; border-radius: 50%; background: rgba(255,255,255,.07); right: -140px; top: -120px; }
    .login-brand::after { content: ''; position: absolute; width: 300px; height: 300px; border-radius: 50%; background: rgba(255,255,255,.06); left: -90px; bottom: -90px; }
    .login-brand > * { position: relative; z-index: 1; }
    .login-form { display: grid; place-items: center; padding: 2rem 1.5rem; background: #fff; }
    @media (max-width: 991.98px) {
        .login-wrap { grid-template-columns: 1fr; }
        .login-brand { padding: 2rem 1.5rem; }
    }
</style>
