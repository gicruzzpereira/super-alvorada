{
  const summaryTabs = [...document.querySelectorAll('[data-summary-tab]')];
  const summaryPanels = document.querySelectorAll('[data-summary-panel]');
  summaryTabs.forEach(tab => tab.addEventListener('click', () => {
    summaryTabs.forEach(button => button.setAttribute('aria-pressed', String(button === tab)));
    summaryPanels.forEach(panel => { panel.hidden = panel.id !== tab.dataset.summaryTab; });
  }));
}
