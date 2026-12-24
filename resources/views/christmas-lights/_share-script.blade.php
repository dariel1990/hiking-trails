<script>
/**
 * Share sheet state for the Christmas contests, spread into an Alpine
 * component next to the christmas-lights._share partial. Uses the native
 * share sheet where there is one (iOS, mobile browsers), otherwise our own
 * (Android app WebView, desktop).
 */
function lightsShareText(contestTitle, status, noun) {
    return status === 'open'
        ? `Vote for your favourite ${noun} in the ${contestTitle}! 🎄`
        : `Check out the ${contestTitle}! 🎄`;
}

function lightsShareSheet() {
    return {
        shareSheet: { open: false, url: '', title: '', text: '', copied: false },

        async openShare({ url, title, text }) {
            if (navigator.share) {
                try {
                    await navigator.share({ title, text, url });
                    return;
                } catch (e) {
                    if (e.name === 'AbortError') { return; }
                }
            }

            this.shareSheet = { open: true, url, title, text, copied: false };
        },

        closeShare() {
            this.shareSheet.open = false;
        },

        shareLinks() {
            const url = encodeURIComponent(this.shareSheet.url);
            const text = encodeURIComponent(this.shareSheet.text);
            return {
                facebook: `https://www.facebook.com/sharer/sharer.php?u=${url}`,
                whatsapp: `https://wa.me/?text=${text}%20${url}`,
                x: `https://twitter.com/intent/tweet?url=${url}&text=${text}`,
                email: `mailto:?subject=${encodeURIComponent(this.shareSheet.title)}&body=${text}%0A%0A${url}`,
            };
        },

        async copyShareLink(input) {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(this.shareSheet.url);
                } else {
                    input.select();
                    document.execCommand('copy');
                }
                this.shareSheet.copied = true;
                setTimeout(() => { this.shareSheet.copied = false; }, 2000);
            } catch (e) {
                input.select();
            }
        },
    };
}
</script>
