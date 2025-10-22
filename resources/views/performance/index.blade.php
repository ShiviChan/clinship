<html>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>

<link href="/css/app.css" rel="stylesheet">
<link href="/css/style.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.4.0/css/font-awesome.min.css">
<link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">

<!-- Latest compiled and minified CSS -->
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" integrity="sha384-BVYiiSIFeK1dGmJRAkycuHAHRg32OmUcww7on3RYdg4Va+PmSTsz/K68vbdEjh4u" crossorigin="anonymous">
<link rel="stylesheet" href="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/css/bootstrap-multiselect.css') }}">

<!-- Optional theme -->
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap-theme.min.css" integrity="sha384-rHyoN1iRsVXV4nD0JutlnGaslCJuC7uwjduW9SVrLvRYooPp2bWYgmgJQIXwl/Sp" crossorigin="anonymous">

<script type="text/javascript">
    google.charts.load('current', {
        'packages': ['corechart']
    });
    google.charts.setOnLoadCallback(drawChart);

    function drawChart() {
        var data = new google.visualization.DataTable();
        data.addColumn('string', 'Date');
        data.addColumn('number', 'Delivered Per Day');
        data.addColumn('number', 'Pickup Per Day');
        data.addRows(<?php echo json_encode($dataPoints); ?>);

        var view = new google.visualization.DataView(data);
        view.setColumns([0, 1, {
            calc: 'stringify',
            sourceColumn: 1,
            type: 'string',
            role: 'annotation'
        }, 2, {
            calc: 'stringify',
            sourceColumn: 2,
            type: 'string',
            role: 'annotation'
        }, ]);

        var options = {
            title: 'Last 30 Days Performance',
            responsive: true,
            curveType: 'function',
            legend: {
                position: 'bottom'
            },
            pointSize: 5,
            pointsVisible: true,
            animation: {
                duration: 1000,
                easing: 'out'
            },
            series: {
                0: {
                    color: '#008000'
                },
                1: {
                    color: '#FF0000'
                }
            }
        };

        var chart = new google.visualization.LineChart(document.getElementById('curve_chart'));

        chart.draw(view, options);
    }
</script>


<script type="text/javascript">
    google.charts.load('current', {
        'packages': ['gauge']
    });
    google.charts.setOnLoadCallback(drawChart);

    function drawChart() {

        var data = google.visualization.arrayToDataTable([
            ['Label', 'Value'],
            ['Delivered', <?php echo $deliveryPercent ?>],
            ['Undelivered', <?php echo $undeliveredPercent ?>]
        ]);

        var options = {
            responsive: true,
            minorTicks: 20
        };

        var chart = new google.visualization.Gauge(document.getElementById('chart_div'));

        chart.draw(data, options);
    }
</script>

<script type="text/javascript">
    google.charts.load('current', {
        packages: ['corechart', 'bar']
    });
    google.charts.setOnLoadCallback(drawChart);

    function drawChart() {
        var data = google.visualization.arrayToDataTable(<?php echo json_encode($todaysBranchWisePerformance, true) ?>);

        var options = {
            chart: {
                title: 'Branchwise Performance',
            },
            series: {
                0: {
                    color: '#FFA500'
                },
                1: {
                    color: '#006400'
                },
                2: {
                    color: '#ff0000'
                }
            }
        };

        var chart = new google.charts.Bar(document.getElementById('columnchart_material'));
        chart.draw(data, google.charts.Bar.convertOptions(options));
    }
</script>

<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-10">
                <div id="curve_chart" style="height: 300px;"></div>
            </div>
            <div class="col-md-2">
                <div id="chart_div"></div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div id="columnchart_material" style="width: 90%; height: 350px;"></div>
            </div>
        </div>

    </div>

</body>

<script>
    setTimeout(function() {
        window.location.reload();
    }, 600000);
</script>

</html>