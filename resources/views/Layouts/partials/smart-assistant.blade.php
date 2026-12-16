
{{-- زر المساعد الذكي العائم --}}
<div class="admin-assistant">

    <a href="{{ url('/smart-assistant') }}"
       class="assistant-toggle"
       title="المساعد الذكي"
       aria-label="المساعد الذكي">

        <i class="bi bi-robot"></i>

    </a>

</div>

<style>

    .admin-assistant {
        position: fixed;
        left: 24px;
        bottom: calc(var(--footer-height, 60px) + 86px);
        z-index: 1040;
    }

    .assistant-toggle {
        width: 54px;
        height: 54px;
        border: none;
        border-radius: 50%;
        background: var(--accent-color);
        color: #fff;
        font-size: 25px;

        display: flex;
        align-items: center;
        justify-content: center;

        text-decoration: none;
        cursor: pointer;
        transition: 0.3s;

        box-shadow: 0 8px 22px
            color-mix(
                in srgb,
                var(--accent-color),
                transparent 55%
            );
    }

    .assistant-toggle:hover {
        transform: scale(1.06);
        color: #fff;
        background: var(--accent-color);
    }

    .assistant-toggle:active {
        transform: scale(0.95);
    }

    @media (max-width: 1199px) {

        .admin-assistant {
            left: 16px;
            bottom: calc(var(--footer-height, 60px) + 16px);
        }

        .assistant-toggle {
            width: 48px;
            height: 48px;
            font-size: 23px;
        }

    }

</style>
