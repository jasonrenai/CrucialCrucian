(function () {
	function placeFooterAd() {
		var ad = document.querySelector('.cc-ads-footer-slot');
		var foot = document.getElementById('cc-site-footer');
		if (ad && foot && foot.parentNode) {
			foot.parentNode.insertBefore(ad, foot);
		}
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', placeFooterAd);
	} else {
		placeFooterAd();
	}
	window.addEventListener('load', placeFooterAd);
})();
