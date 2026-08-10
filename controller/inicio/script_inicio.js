var _CTRL_INICIO = "../../controller/inicio/controller_inicio.php";

$(function () {
    $("#btnLogout").click(function () {
        bootbox.confirm({
            title: tituloConfirmarLogout(),
            message: mensajeConfirmarLogout(),
            buttons: {
                cancel:  { label: "Cancelar", className: "btnCancel" },
                confirm: { label: "Aceptar",  className: "btn-success" }
            },
            closeButton: false,
            callback: function (result) {
                if (result) {
                    $.ajax({
                        url: "../../controller/signin/controller_login.php",
                        type: "POST",
                        data: { action: 2 },
                        success: function () { location.href = "../../index.php"; }
                    });
                }
            }
        });
    });

    if (document.body.dataset.rol === "alumno") {
        cargarInfoAlumno();
        cargarAsignaciones();
    } else {
        cargarDashboard();
    }
});

function ucfirst(str) {
    return str ? str.charAt(0).toUpperCase() + str.slice(1) : str;
}

// ── Alumno ───────────────────────────────────────────────────────────

function cargarInfoAlumno() {
    $.ajax({
        url: _CTRL_INICIO + "?action=2",
        cache: false,
        type: "GET",
        dataType: "JSON",
        success: function (info) {
            if (!info) return;
            $("#info-nombre").text(info.nombre_completo || $("#info-nombre").text());
            $("#info-correo").text(info.correo_institucional || "—");
            $("#info-matricula").text(info.matricula || "—");
            $("#info-rol").text(info.rol ? ucfirst(info.rol) : $("#info-rol").text());
            $("#info-programa").text(info.programa ? ucfirst(info.programa) : "—");
            $("#info-telefono").text(info.telefono || "—");
        }
    });
}

function cargarAsignaciones() {
    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php?action=8",
        cache: false,
        type: "GET",
        dataType: "JSON",
        success: function (response) {
            $("#asignaciones-tbody").html(renderTablaAsignacionesInicio(response));
        }
    });
}

// ── Admin / tutor / comité ──────────────────────────────────────────

function cargarDashboard() {
    $.ajax({
        url: _CTRL_INICIO + "?action=1",
        cache: false,
        type: "GET",
        dataType: "JSON",
        success: function (data) {
            if (!data) return;

            $("#stat-total-espacios").text(data.statsEspacios.total || 0);
            $("#stat-reservas-activas").text(data.statsAsignaciones.activas || 0);

            var pendientes = parseInt(data.solicitudesPendientes, 10) || 0;
            if (pendientes > 0) {
                $("#pendientes-count").text(pendientes);
                $("#pendientes-banner").css("display", "block");
            }

            pintarReservaciones(data.reservacionesRecientes);
            pintarGraficas(data.chartData);
        }
    });
}

function pintarReservaciones(rows) {
    $("#reservaciones-tbody").html(renderTablaReservaciones(rows));
}

function pintarGraficas(chartData) {
    Chart.defaults.font.family = "'Helvetica Neue', Arial, sans-serif";
    Chart.defaults.font.size   = 11;
    Chart.defaults.color       = "#555";

    var _tickOpts = { color: "#777", font: { size: 10 }, maxTicksLimit: 5 };
    var _gridOpts = { color: "rgba(0,0,0,.06)", drawBorder: false };
    var _palette  = ["#691C32", "#A57F2C", "#6d6e71", "#b5b5b5", "#003876", "#0066cc", "#00a499"];

    var labels  = chartData.map(function (r) { return ucfirst(r.tipo_espacio); });
    var totales = chartData.map(function (r) { return parseInt(r.total, 10) || 0; });
    var ocup    = chartData.map(function (r) { return parseInt(r.ocupadas, 10) || 0; });
    var pieColors = _palette.slice(0, labels.length);

    var barCtx = document.getElementById("chartBarTipos");
    if (barCtx) {
        new Chart(barCtx, {
            type: "bar",
            data: {
                labels: labels,
                datasets: [
                    { label: "Total", data: totales, backgroundColor: "#691C32", borderRadius: 3, barPercentage: 0.6 },
                    { label: "Ocupadas", data: ocup, backgroundColor: "#A57F2C", borderRadius: 3, barPercentage: 0.6 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: "bottom", labels: { font: { size: 10 }, boxWidth: 10, padding: 10 } }
                },
                scales: {
                    x: { grid: _gridOpts, ticks: _tickOpts },
                    y: { beginAtZero: true, grid: _gridOpts, ticks: { ..._tickOpts, stepSize: 1 } }
                }
            }
        });
    }

    var pieCtx = document.getElementById("chartPieDist");
    if (pieCtx) {
        new Chart(pieCtx, {
            type: "doughnut",
            data: {
                labels: labels,
                datasets: [{ data: totales, backgroundColor: pieColors, borderWidth: 2, borderColor: "#fff", hoverOffset: 6 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "60%",
                plugins: {
                    legend: { position: "right", labels: { font: { size: 10 }, boxWidth: 10, padding: 8 } }
                }
            }
        });
    }
}
