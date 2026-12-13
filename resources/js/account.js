const accountTabs = document.querySelectorAll('[role="tab"][data-account-tab]');
const accountSwitchButtons = document.querySelectorAll('.account-switch-prompt [data-account-tab]');
const accountPanels = document.querySelectorAll('[data-account-panel]');

function showAccountPanel(name) {
    accountTabs.forEach((tab) => {
        const isSelected = tab.dataset.accountTab === name;
        tab.classList.toggle('is-active', isSelected);
        tab.setAttribute('aria-selected', String(isSelected));
        tab.tabIndex = isSelected ? 0 : -1;
    });

    accountPanels.forEach((panel) => {
        panel.hidden = panel.dataset.accountPanel !== name;
    });
}

accountTabs.forEach((tab) => {
    tab.addEventListener('click', () => showAccountPanel(tab.dataset.accountTab));
    tab.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
            return;
        }

        event.preventDefault();
        const nextTab = tab.dataset.accountTab === 'login' ? 'register' : 'login';
        const nextTabElement = document.querySelector(`[role="tab"][data-account-tab="${nextTab}"]`);
        nextTabElement.focus();
        showAccountPanel(nextTab);
    });
});

accountSwitchButtons.forEach((button) => {
    button.addEventListener('click', () => showAccountPanel(button.dataset.accountTab));
});
