@include('christmas-lights._share-script')
<script>
/**
 * Christmas contest page (houses or parade floats): voting, countdown, photo viewer, sharing
 * and scrolling to an entry (from the map, the podium, the sticky bar or a
 * shared #entry-N link).
 */
function lightsContest(config) {
    return {
        ...config,
        ...lightsShareSheet(),
        submitting: false,
        highlightedId: null,
        countdown: { total: 0, days: 0, hours: 0, minutes: 0, seconds: 0 },
        toast: { show: false, message: '', error: false },
        lightbox: { open: false, entryId: null, index: 0 },
        touchStart: null,
        toastTimer: null,

        init() {
            this.tick();
            setInterval(() => this.tick(), 1000);
            window.addEventListener('lights-show-entry', (e) => this.scrollToEntry(e.detail.id));

            const sharedEntry = window.location.hash.match(/^#entry-(\d+)$/);
            if (sharedEntry) {
                setTimeout(() => this.scrollToEntry(Number(sharedEntry[1])), 400);
            }
        },

        /**
         * Share the contest, or one entry when given its entry id.
         */
        share(entryId = null) {
            const url = entryId ? `${this.shareUrl}#entry-${entryId}` : this.shareUrl;
            const title = entryId ? this.labels[entryId] : this.contestTitle;
            const text = entryId
                ? `Check out ${this.labels[entryId]} in the ${this.contestTitle}! 🎄`
                : lightsShareText(this.contestTitle, this.status, this.noun);

            this.openShare({ url, title, text });
        },

        tick() {
            const date = this.status === 'upcoming' ? this.startsAt : this.endsAt;
            if (!date) { return; } // A draft without voting dates.
            const target = new Date(date).getTime();
            const total = Math.max(0, target - Date.now());
            this.countdown = {
                total,
                days: Math.floor(total / 86400000),
                hours: Math.floor(total / 3600000) % 24,
                minutes: Math.floor(total / 60000) % 60,
                seconds: Math.floor(total / 1000) % 60,
            };
            // Opening or closing time reached while the page is open.
            if (total === 0 && this.status !== 'closed') {
                this.status = this.status === 'upcoming' ? 'open' : 'closed';
            }
        },

        async vote(entryId) {
            if (this.isPreview || this.status !== 'open' || this.submitting || !entryId) { return; }
            if (this.isGuest) { window.location.href = this.signInUrl; return; }
            if (!this.isVerified) { window.location.href = this.verifyUrl; return; }
            if (this.votedEntryId === entryId) { this.showToast('This is already your vote. 🎄'); return; }

            this.submitting = true;
            try {
                const res = await fetch(this.voteUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ entry_id: entryId }),
                });
                const data = await res.json().catch(() => ({}));

                if (res.status === 401) { window.location.href = this.signInUrl; return; }
                if (res.status === 419) {
                    this.showToast('Refreshing the page. Please vote again in a moment.', true);
                    setTimeout(() => window.location.reload(), 1200);
                    return;
                }
                if (res.status === 429) { this.showToast('Slow down a little and try again in a minute.', true); return; }
                if (!res.ok) { throw new Error(data.errors?.entry_id?.[0] || data.message || 'Your vote could not be saved.'); }

                const changed = this.votedEntryId !== null;
                this.votedEntryId = data.voted_entry_id;
                window.dispatchEvent(new CustomEvent('lights-vote-changed', { detail: { id: this.votedEntryId } }));
                this.showToast(changed
                    ? `Vote changed to ${this.labels[this.votedEntryId]} ✨`
                    : `Thanks for voting! You picked ${this.labels[this.votedEntryId]} 🎄`);
            } catch (e) {
                this.showToast(e.message, true);
            } finally {
                this.submitting = false;
            }
        },

        showToast(message, error = false) {
            clearTimeout(this.toastTimer);
            this.toast = { show: true, message, error };
            this.toastTimer = setTimeout(() => { this.toast.show = false; }, 3500);
        },

        scrollToEntry(id) {
            const el = document.getElementById(`entry-${id}`);
            if (!el) { return; }
            this.closeLightbox();
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            this.highlightedId = null;
            this.$nextTick(() => { this.highlightedId = id; });
            setTimeout(() => { if (this.highlightedId === id) { this.highlightedId = null; } }, 3000);
        },

        currentPhotos() {
            return this.lightbox.entryId ? (this.photos[this.lightbox.entryId] || []) : [];
        },

        openLightbox(entryId, index = 0) {
            this.lightbox = { open: true, entryId, index };
            document.body.style.overflow = 'hidden';
        },

        closeLightbox() {
            if (!this.lightbox.open) { return; }
            this.lightbox.open = false;
            document.body.style.overflow = '';
        },

        step(direction) {
            const count = this.currentPhotos().length;
            if (count < 2) { return; }
            this.lightbox.index = (this.lightbox.index + direction + count) % count;
        },

        swipe(endX) {
            if (this.touchStart === null) { return; }
            const delta = endX - this.touchStart;
            if (Math.abs(delta) > 50) { this.step(delta < 0 ? 1 : -1); }
            this.touchStart = null;
        },
    };
}
</script>
