<section class="auth-page">
  <div class="auth-card">
    <a href="index.php?page=Landing" class="auth-brand">
      <span class="auth-brand-row">
        <img src="{{~BASE_DIR}}/public/img/logo.png" alt="" width="48" height="48" class="auth-brand-icon" />
        <span class="auth-brand-name">Smart<span class="auth-brand-accent">Clinic</span></span>
      </span>
      <span class="auth-brand-tag">Sistema de gestión de citas médicas</span>
    </a>
    <h1>Nueva contraseña</h1>

    {{if successMsg}}
    <div class="success">{{successMsg}}</div>
    <p class="note"><a href="index.php?page=Sec_Login">Ir a iniciar sesión</a></p>
    {{endif successMsg}}

    {{if generalError}}
    <div class="error general-error">{{generalError}}</div>
    {{endif generalError}}

    {{if tokenValido}}
    <form class="auth-form" method="post" action="index.php?page=Sec_Resetear" novalidate>
      <input type="hidden" name="token" value="{{token}}" />

      <div class="form-group">
        <label for="txtPswd">Nueva contraseña</label>
        <input class="input" type="password" id="txtPswd" name="txtPswd" required
          autocomplete="new-password" placeholder="********" />
        {{if errorPswd}}
        <div class="error">{{errorPswd}}</div>
        {{endif errorPswd}}
      </div>

      <div class="form-group">
        <label for="txtPswdConfirm">Confirmar contraseña</label>
        <input class="input" type="password" id="txtPswdConfirm" name="txtPswdConfirm" required
          autocomplete="new-password" placeholder="********" />
        {{if errorPswdConfirm}}
        <div class="error">{{errorPswdConfirm}}</div>
        {{endif errorPswdConfirm}}
      </div>

      <div class="actions">
        <button class="btn-primary" id="btnResetear" type="submit">Cambiar contraseña</button>
      </div>
    </form>
    {{endif tokenValido}}
  </div>
</section>