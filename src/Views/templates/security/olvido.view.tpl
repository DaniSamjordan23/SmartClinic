<section class="auth-page">
  <div class="auth-card">
    <a href="index.php?page=Landing" class="auth-brand">
      <span class="auth-brand-row">
        <img src="{{~BASE_DIR}}/public/img/logo.png" alt="" width="48" height="48" class="auth-brand-icon" />
        <span class="auth-brand-name">Smart<span class="auth-brand-accent">Clinic</span></span>
      </span>
      <span class="auth-brand-tag">Sistema de gestión de citas médicas</span>
    </a>
    <h1>¿Olvidó su contraseña?</h1>

    {{if successMsg}}
    <div class="success">{{successMsg}}</div>
    {{endif successMsg}}

    {{ifnot successMsg}}
    <form class="auth-form" method="post" action="index.php?page=Sec_Olvido" novalidate>
      <div class="form-group">
        <label for="txtEmail">Correo electrónico</label>
        <input class="input" type="email" id="txtEmail" name="txtEmail" value="{{txtEmail}}" required
          autocomplete="email" placeholder="usuario@dominio.com" />
        {{if errorEmail}}
        <div class="error">{{errorEmail}}</div>
        {{endif errorEmail}}
      </div>

      {{if generalError}}
      <div class="error general-error">{{generalError}}</div>
      {{endif generalError}}

      <div class="actions">
        <button class="btn-primary" id="btnEnviar" type="submit">Enviar enlace</button>
      </div>
    </form>
    {{endifnot successMsg}}

    <p class="note"><a href="index.php?page=Sec_Login">← Volver a iniciar sesión</a></p>
  </div>
</section>