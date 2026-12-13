// กด Esc เพื่อปิดเมนูและป๊อปอัป (รายการแก้ไข SUS ข้อ 21)
// ปิดทีละชั้น: หน้าต่างแชทผู้ช่วย > ป๊อปอัป (modal) > เมนูมือถือ > เมนูดรอปดาวน์บนแถบด้านบน
(() => {
    const isVisible = el => {
        const style = getComputedStyle(el);
        return style.display !== 'none' && style.visibility !== 'hidden' && el.getClientRects().length > 0;
    };

    const closeModal = () => {
        const modals = [...document.querySelectorAll('.modal, .modal-overlay, .ww-modal, [id$="Modal"], [role="dialog"]')]
            .filter(el => getComputedStyle(el).position === 'fixed' && isVisible(el))
            .filter(el => !el.closest('#wanawan-live-chat-root'));
        const modal = modals[modals.length - 1];
        if (!modal) return false;
        const closer = modal.querySelector(
            '.modal-close, .ww-modal__close, [data-close], [aria-label="ปิด"], [id^="close"], .btn-close, .close'
        );
        if (closer) {
            closer.click();
        } else {
            modal.classList.remove('open', 'show', 'active');
            if (isVisible(modal)) modal.style.display = 'none';
        }
        return true;
    };

    const closeHeaderDropdowns = () => {
        let closed = false;
        document.querySelectorAll('.quick-post-wrapper, .notification-wrapper').forEach(wrap => {
            if (wrap.matches(':hover, :focus-within')) {
                wrap.classList.add('is-dismissed');
                if (wrap.contains(document.activeElement)) document.activeElement.blur();
                closed = true;
            }
        });
        return closed;
    };
    // เปิดได้อีกครั้งเมื่อเลื่อนเมาส์ออกแล้วกลับมา หรือโฟกัสใหม่
    document.addEventListener('mouseout', event => {
        const wrap = event.target.closest?.('.is-dismissed');
        if (wrap && !wrap.contains(event.relatedTarget)) wrap.classList.remove('is-dismissed');
    });
    document.addEventListener('focusin', event => {
        const wrap = event.target.closest?.('.is-dismissed');
        if (wrap && !wrap.contains(event.relatedTarget)) wrap.classList.remove('is-dismissed');
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || event.defaultPrevented) return;
        if (document.querySelector('.swal2-container')) return; // SweetAlert ปิดเองอยู่แล้ว

        const chatModal = document.getElementById('wanawan-chat-modal');
        // wanawanChat ประกาศเป็น const ใน live_chat_widget.php จึงไม่อยู่บน window
        if (chatModal && chatModal.style.display !== 'none' && typeof wanawanChat !== 'undefined') {
            wanawanChat.toggleChat();
            return;
        }
        if (closeModal()) return;

        const sidebar = document.getElementById('mobileSidebar');
        if (sidebar?.classList.contains('active')) {
            document.getElementById('closeMobileMenuBtn')?.click();
            document.getElementById('openMobileMenuBtn')?.focus();
            return;
        }
        closeHeaderDropdowns();
    });
})();
