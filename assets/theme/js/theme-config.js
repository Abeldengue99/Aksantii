(() => {
  const script = document.currentScript;
  const baseUrl = script?.dataset.baseUrl || '/';
  const jsPath = script?.dataset.jspath || `${baseUrl}assets/theme/js/`;
  window.VAMTAM_FRONT = {
    ajaxurl: `${baseUrl}api/`,
    jspath: jsPath,
    mobile_header_breakpoint: '900px',
    cube_path: `${baseUrl}assets/theme/`,
    beaver_responsive: '992',
    beaver_small: '768',
    content_width: '1260',
  };
  window.FLBuilderLayoutConfig = {
    anchorLinkAnimations: { duration: 1000, easing: 'swing', offset: 100 },
    paths: { pluginUrl: `${baseUrl}assets/theme/`, wpAjaxUrl: `${baseUrl}api/` },
    breakpoints: { small: 768, medium: 992, large: 1200 },
    waypoint: { offset: 80 },
    emptyColWidth: '0%',
  };
})();
