// Like button (heart). Logged in: the like is saved in the account. Visitors: in the browser (localStorage).
document.addEventListener('DOMContentLoaded', () => {
    const isLoggedIn = !!d2gcLikeButtonData.nonce;

    const getStoredLikes = () => JSON.parse(localStorage.getItem('likedPosts')) || [];

    const showLiked = (button, liked) => {
        // icon font of the plugin, or the older icon classes in templates of a theme
        const [full, empty] = /\bd2cif-heart/.test(button.className) ? ['d2cif-heart-full', 'd2cif-heart'] : ['icon-heart-filled', 'icon-heart'];
        button.classList.toggle(full, liked);
        button.classList.toggle(empty, !liked);
    };

    const showStoredLikes = () => {
        if (isLoggedIn) return;
        const likedPosts = getStoredLikes();
        document.querySelectorAll('.like-button').forEach(button => showLiked(button, likedPosts.includes(button.dataset.postId)));
    };

    // on the document, so it also works for doctors loaded later (filter, load more)
    document.addEventListener('click', event => {
        const button = event.target.closest('.like-button');
        if (!button) return;

        const postId = button.dataset.postId;

        if (!isLoggedIn) {
            const likedPosts = getStoredLikes();
            const liked = !likedPosts.includes(postId);
            localStorage.setItem('likedPosts', JSON.stringify(liked ? [...likedPosts, postId] : likedPosts.filter(id => id !== postId)));
            showLiked(button, liked);
            return;
        }

        fetch(d2gcLikeButtonData.ajax_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'd2gc_handle_like',
                post_id: postId,
                nonce: d2gcLikeButtonData.nonce,
            }),
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showLiked(button, data.data.action === 'liked');
                } else {
                    console.error(data.data.message);
                }
            })
            .catch(error => console.error('Error:', error));
    });

    showStoredLikes();
    jQuery(document).on('ajaxComplete', showStoredLikes);
});
