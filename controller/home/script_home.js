var _CTRL_HOME = "../../controller/home/controller_home.php";

$(function () {
    $("#btnLogout").click(function () {
        bootbox.confirm({
            title: "<h4>Cerrar sesión</h4>",
            message: "<h5>¿Desea cerrar la sesión?</h5>",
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

    if (window.ROL_USUARIO === "alumno") {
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
        url: _CTRL_HOME + "?action=2",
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
            var tbody = $("#asignaciones-tbody");
            tbody.empty();

            if (!response || response.length === 0) {
                tbody.append('<tr><td colspan="5" style="padding:16px; text-align:center; color:#999;">Sin asignaciones actuales</td></tr>');
                return;
            }

            response.forEach(function (asig) {
                var clase_fila = (asig.vencida == "t" || asig.vencida === true) ? 'style="background:#fff3cd;"' : "";
                var estado_badge = (asig.vencida == "t" || asig.vencida === true) ?
                    '<span style="background:#dc3545; color:#fff; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600;">VENCIDA</span>' :
                    '<span style="background:#28a745; color:#fff; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600;">ACTIVA</span>';

                tbody.append(
                    "<tr " + clase_fila + ">" +
                    '  <td style="padding:12px 16px;">' + asig.nombre_espacio + "</td>" +
                    '  <td style="padding:12px 16px;">' + asig.nombre_edificio + "</td>" +
                    '  <td style="padding:12px 16px; text-align:center;">' + asig.fecha_inicio + "</td>" +
                    '  <td style="padding:12px 16px; text-align:center;">' + asig.fecha_fin + "</td>" +
                    '  <td style="padding:12px 16px; text-align:center;">' + estado_badge + "</td>" +
                    "</tr>"
                );
            });
        }
    });
}

// ── Admin / tutor / comité ──────────────────────────────────────────

function cargarDashboard() {
    $.ajax({
        url: _CTRL_HOME + "?action=1",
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
    var estadoColors = { aprobado: "#28a745", pendiente: "#fd7e14", rechazado: "#dc3545" };
    var tbody = $("#reservaciones-tbody");
    tbody.empty();

    if (!rows || rows.length === 0) {
        tbody.append('<tr><td colspan="4" style="padding:16px;text-align:center;color:#999;">Sin reservaciones registradas</td></tr>');
        return;
    }

    rows.forEach(function (rv, i) {
        var bg  = i % 2 === 0 ? "#fff" : "#fafafa";
        var col = estadoColors[rv.estado_asignacion] || "#6c757d";
        tbody.append(
            '<tr style="background:' + bg + ';border-bottom:1px solid #ececec;">' +
            '  <td style="padding:10px 16px;">' + rv.nombre_espacio + "</td>" +
            '  <td style="padding:10px 16px;">' + rv.usuario + "</td>" +
            '  <td style="padding:10px 16px;text-align:center;color:#555;">' + rv.horario + "</td>" +
            '  <td style="padding:8px 16px;text-align:center;">' +
            '    <span style="background:' + col + ';color:#fff;padding:4px 14px;border-radius:20px;font-size:11px;font-weight:600;">' +
                   ucfirst(rv.estado_asignacion) +
            "    </span>" +
            "  </td>" +
            "</tr>"
        );
    });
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
