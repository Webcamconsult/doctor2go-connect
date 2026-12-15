// Keeps the timezone of the visitor in a cookie (30 days), PHP reads it with d2gc_get_user_timezone().
document.addEventListener('DOMContentLoaded', () => {
    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (!timezone) {
        return;
    }

    let cookie = 'd2gc_user_timezone=' + encodeURIComponent(timezone) + '; max-age=' + (30 * 24 * 60 * 60) + '; path=' + d2gcTimezone.path + '; SameSite=Lax';
    if (d2gcTimezone.domain) {
        cookie += '; domain=' + d2gcTimezone.domain;
    }
    if (window.location.protocol === 'https:') {
        cookie += '; Secure';
    }
    document.cookie = cookie;
});
