var captchaCodeRegistration = '';
var captchaCodeLogin = '';
var captchaCodeWalkin = '';
var captchaCodeEmail = '';
var captchaCodeCalendar = '';

function correctCaptchaRegistration(response) {
    captchaCodeRegistration = response;
}
function correctCaptchaLogin(response) {
    captchaCodeLogin = response;
}
function correctCaptchaWalkin(response) {
    captchaCodeWalkin = response;
}
function correctCaptchaEmail(response) {
    captchaCodeEmail = response;
}
function correctCaptchaCalendar(response) {
    captchaCodeCalendar = response;
}

function d2gcOnloadCallback() {

    if (typeof grecaptcha === 'undefined') {
        return;
    }

    // Registration captcha
    if (document.getElementById(d2gcRecaptchaVars.elementIdRegistration)) {
        grecaptcha.render(d2gcRecaptchaVars.elementIdRegistration, {
            sitekey: d2gcRecaptchaVars.siteKey,
            callback: correctCaptchaRegistration
        });
    }

    // Login captcha
    if (document.getElementById(d2gcRecaptchaVars.elementIdLogin)) {
        grecaptcha.render(d2gcRecaptchaVars.elementIdLogin, {
            sitekey: d2gcRecaptchaVars.siteKey,
            callback: correctCaptchaLogin
        });
    }

    // Walk-in captcha
    if (document.getElementById(d2gcRecaptchaVars.elementIdWalkin)) {
        grecaptcha.render(d2gcRecaptchaVars.elementIdWalkin, {
            sitekey: d2gcRecaptchaVars.siteKey,
            callback: correctCaptchaWalkin
        });
    }

    // Email captcha
    if (document.getElementById(d2gcRecaptchaVars.elementIdEmail)) {
        grecaptcha.render(d2gcRecaptchaVars.elementIdEmail, {
            sitekey: d2gcRecaptchaVars.siteKey,
            callback: correctCaptchaEmail
        });
    }

    // Calendar captcha
    if (document.getElementById(d2gcRecaptchaVars.elementIdCalendar)) {
        grecaptcha.render(d2gcRecaptchaVars.elementIdCalendar, {
            sitekey: d2gcRecaptchaVars.siteKey,
            callback: correctCaptchaCalendar
        });
    }
}