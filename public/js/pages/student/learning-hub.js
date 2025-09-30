document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.tool-tab');
    const tools = document.querySelectorAll('.tool-instance');

    if (!tabs.length) return; // Exit if not on the learning hub page

    // Tab switching logic
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            tools.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            document.getElementById(tab.dataset.tool + '-tool').classList.add('active');
        });
    });
});
