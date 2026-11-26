(function () {
	var canvas = document.getElementById("ald-chart");
	var points = Array.isArray(window.aldChart) ? window.aldChart : [];
	points = points.filter(function (point) {
		return point && typeof point.value === "number";
	});
	if (canvas && points.length >= 2 && canvas.getContext) {
		var context = canvas.getContext("2d");
		var width = canvas.width;
		var height = canvas.height;
		var pad = 28;
		var min = points[0].value;
		var max = points[0].value;
		points.forEach(function (point) {
			min = Math.min(min, point.value);
			max = Math.max(max, point.value);
		});
		if (min === max) {
			min = min - 1;
			max = max + 1;
		}
		context.clearRect(0, 0, width, height);
		context.strokeStyle = "#1f4b5a";
		context.lineWidth = 2;
		context.beginPath();
		points.forEach(function (point, index) {
			var x = pad + (index * (width - pad * 2)) / (points.length - 1);
			var y = height - pad - ((point.value - min) * (height - pad * 2)) / (max - min);
			if (index === 0) {
				context.moveTo(x, y);
			} else {
				context.lineTo(x, y);
			}
		});
		context.stroke();
		canvas.setAttribute("aria-label", points.length + " measured points, from " + min + " to " + max);
	}

	var form = document.getElementById("ald-settings-form");
	var remove = document.getElementById("ald-delete-data");
	if (form && remove) {
		form.addEventListener("submit", function (event) {
			if (remove.checked && !window.confirm("Delete diagnostic history when the plugin is deleted? This cannot be undone.")) {
				event.preventDefault();
			}
		});
	}
})();
