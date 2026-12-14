@pushOnce('styles')
<style>
    @keyframes smartlab-confetti-jatuh {
        0% { transform: translate3d(0, -14px, 0) rotate(0deg); opacity: 0; }
        12% { opacity: 1; }
        100% { transform: translate3d(var(--konfeti-arah, 0px), 260px, 0) rotate(420deg); opacity: 0; }
    }

    .smartlab-konfeti {
        position: absolute;
        top: -6px;
        border-radius: 2px;
        animation-name: smartlab-confetti-jatuh;
        animation-timing-function: cubic-bezier(0.22, 0.61, 0.36, 1);
        animation-iteration-count: 1;
        animation-fill-mode: both;
    }
</style>
@endPushOnce
