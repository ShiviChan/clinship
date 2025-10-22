@extends('layouts.app')

@section('content')
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <div class="text-center">
                <h2><strong>Dashboard</strong></h2>
            </div>
        </div>
        <div class="row">
            <div class="col-xs-8 col-xs-offset-2" style="margin-top:10px; z-index:0">
                <div class="input-group">
                    <div class="input-group-btn search-panel">
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown">
                            <span id="search_concept">Search: </span>
                        </button>
                    </div>
                    <input type="hidden" name="search_param" value="all" id="search_param">
                    <input type="text" class="form-control" name="x" id="search_box"
                        placeholder="Enter multiple Order numbers separated by space.." onkeyup="up()" onkeydown="down()">
                    <span class="input-group-btn">
                        <button class="btn btn-default" type="button"><i class="fa fa-search" aria-hidden="true"></i>
                        </button>
                    </span>
                </div>
            </div>
        </div>
        <div class="row" id="search-results">
            <div style="margin-top:10px; margin-bottom:0px;">
                <div class="panel panel-primary" style="margin-top: 10px; border:0">
                    <div class="panel-heading" style="padding: 25px 10px; position: relative;">
                        <form method="GET" action="/3pl-dashboard" name="periodForm">
                            <div id="reportrange_right" class="pull-left"
                                style="position: absolute; top:19%; cursor: pointer; padding: 5px 10px; border: 1px solid #ccc">
                                <i class="glyphicon glyphicon-calendar fa fa-calendar"></i>
                                <span></span> <b class="caret"></b>
                            </div>
                            <input type="text" id='first_date' value="{{ $data['firstDate'] }}" name="first_date"
                                style='display: none;'>
                            <input type="text" id='last_date' value="{{ $data['lastDate'] }}" name="last_date"
                                style='display: none;'>
                        </form>
                    </div>
                    <div class="panel-body">
                        <div class="col-md-6 col-sm-12 col-xs-12">
                            <div class="x_panel">
                                <div class="x_title">
                                    <h5 style="color: black"><strong>Total Orders - {{ $data['totalBooked'] }}</strong>
                                    </h5>
                                    <div class="clearfix"></div>
                                </div>
                                <div class="x_content">
                                    <br>
                                    <div class="chart-wrapper" style="width: 100%; height:400px">
                                        <canvas id="myChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-12 col-xs-12">
                            <div class="x_panel">
                                <div class="x_title">
                                    <div class="pull-left">
                                        <h5 style="color: black"><strong>Cod Orders - {{ $data['totalCodOrders'] }}</strong>
                                        </h5>
                                    </div>
                                    <div class="pull-right">
                                        <h5 style="color: black"><strong>Prepaid Orders -
                                                {{ $data['totalPrepaidOrders'] }}</strong>
                                        </h5>
                                    </div>
                                    <div class="clearfix"></div>
                                </div>
                                <div class="x_content">
                                    <br>
                                    <div class="chart-wrapper" style="width: 100%; height:400px">
                                        <canvas id="myPieChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row" style="margin-top:5px;">
                <div class="col-md-10 text-center col-md-offset-1" style="padding-top: 0px; margin-top: -17px;">
                    <div class="col-md-3">
                        <div class="x_content pull-right"
                            style="width:80%; padding:30px; color:white; font-weight: bold; background-color: #2E65B0; margin-right:40px">
                            COD Orders -<br>{{ $data['totalCodOrders'] }}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="x_content pull-right"
                            style="width:80%; padding:30px; color:white; font-weight: bold; background-color: #A6CE39; margin-right:40px">
                            Prepaid Orders -<br>{{ $data['totalPrepaidOrders'] }}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="x_content pull-right"
                            style="width:80%; padding:30px; color:white; font-weight: bold; background-color: #2E65B0; margin-right:40px">
                            COD To Be Remittance -<br>Rs. {{ $data['totalCodToBeRemitted'] }}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="x_content pull-right"
                            style="width:80%; padding:30px; color:white; font-weight: bold; background-color: #A6CE39; margin-right:40px">
                            Total Remitted COD -<br>Rs. {{ $data['totalCodRemitted'] }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="row" style="margin-bottom: 100px; margin-top: 50px">
                <div class="col-md-12" style="height:10px; border-bottom:1px dotted #333;"></div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/chartjs-plugin-datalabels/2.2.0/chartjs-plugin-datalabels.min.js"
        integrity="sha512-JPcRR8yFa8mmCsfrw4TNte1ZvF1e3+1SdGMslZvmrzDYxS69J7J49vkFL8u6u8PlPJK+H3voElBtUCzaXj+6ig=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script>
        $.noConflict();

        jQuery(document).ready(function(e) {


        });

        jQuery(document).ready(function($) {
            $('#calDateRange').val($('#reportrange_right span').html());
            var getUrlParameter = function getUrlParameter(sParam) {
                var sPageURL = decodeURIComponent(window.location.search.substring(1)),
                    sURLVariables = sPageURL.split('&'),
                    sParameterName,
                    i;

                for (i = 0; i < sURLVariables.length; i++) {
                    sParameterName = sURLVariables[i].split('=');
                    if (sParameterName[0] === sParam) {
                        return sParameterName[1] === undefined ? true : sParameterName[1];
                    }
                }
            };

            if (getUrlParameter('first_date')) {
                var first_date = getUrlParameter('first_date');
            } else {
                var first_date = new Date();
            }

            if (getUrlParameter('last_date')) {
                var last_date = getUrlParameter('last_date');
            } else {
                var last_date = new Date();
            }
        });
        var timer;

        function up() {
            timer = setTimeout(function() {
                var keywords = $('#search_box').val();
                if (keywords.length > 0) {
                    $("#loading").show();
                    $.ajax({
                        url: 'ajax-search-orders',
                        method: 'GET',
                        data: {
                            keywords: keywords
                        }
                    }).done(function(response) {
                        $("#loading").hide();
                        $('#search-results').html(response);
                    });
                }
            }, 500);
        }

        function down() {
            clearTimeout(timer);
        }
    </script>

    <script>
        const ctx = document.getElementById('myChart');

        new Chart(ctx, {
            plugins: [ChartDataLabels],
            type: 'bar',
            data: {
                labels: ['Booked', 'Ready For Pickup', 'In Transit', 'Out For Delivery', 'Delivered', 'Undelivered',
                    'RTO'
                ],
                datasets: [{
                    barThickness: 26,
                    label: '',
                    data: [Number(<?php echo number_format($data['bookedPercent'], 2, '.', ','); ?>), Number(<?php echo number_format($data['readyForPickupPercent'], 2, '.', ','); ?>), Number(
                        <?php echo number_format($data['inTransitPercent'], 2, '.', ','); ?>), Number(<?php echo number_format($data['ofdPercent'], 2, '.', ','); ?>), Number(
                        <?php echo number_format($data['deliveredPercent'], 2, '.', ','); ?>), Number(<?php echo number_format($data['undeliveredPercent'], 2, '.', ','); ?>), Number(
                        <?php echo number_format($data['rtoPercent'], 2, '.', ','); ?>)],
                    borderWidth: 2,
                    backgroundColor: 'rgb(47, 116, 181)',
                    borderColor: 'rgb(47, 116, 181)',
                    datalabels: {
                        color: '#000000',
                        anchor: 'end',
                        align: 'top',
                        offset: 1,
                        labels: {
                            title: {
                                font: {
                                    weight: 'bold'
                                }
                            },
                        }
                    },
                }]
            },
            options: {
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                var label = context.dataset.label || '';
                                if (context.parsed.y !== null) {
                                    label += ' ' + context.label + ' - ' + context.parsed.y + '%, Count - ';
                                    if (context.label == 'Booked') {
                                        label += <?php echo $data['Booked']; ?>;
                                    } else if (context.label == 'Ready For Pickup') {
                                        label += <?php echo $data['Ready For Pickup']; ?>;
                                    } else if (context.label == 'In Transit') {
                                        label += <?php echo $data['In Transit']; ?>;
                                    } else if (context.label == 'Out For Delivery') {
                                        label += <?php echo $data['Out For Delivery']; ?>;
                                    } else if (context.label == 'Delivered') {
                                        label += <?php echo $data['Delivered']; ?>;
                                    } else if (context.label == 'Undelivered') {
                                        label += <?php echo $data['Undelivered']; ?>;
                                    } else {
                                        label += <?php echo $data['RTO']; ?>;
                                    }
                                }
                                return label;
                            }
                        }
                    },
                    legend: {
                        display: false
                    },
                    datalabels: {
                        formatter: function(value, context) {
                            return value + '%';
                        }
                    }
                },
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        title: {
                            font: {
                                size: 12,
                                weight: "bold"
                            },
                            color: '#000000'
                        },

                        ticks: {
                            font: {
                                size: 12,
                                weight: "bold"
                            },
                            color: '#000000',
                        },
                    },
                    y: {
                        beginAtZero: true,
                        min: 0,
                        max: 100,
                        ticks: {
                            stepSize: 10,
                            font: {
                                size: 12,
                                weight: "bold"
                            },
                            color: '#000000',
                            callback: function(value, index, values) {
                                return value;
                            }
                        },
                        grid: {
                            display: true
                        }
                    }
                }
            },
        });
        const ctxx = document.getElementById('myPieChart');
        new Chart(ctxx, {
            type: 'pie',
            data: {
                labels: ['Cod', 'Prepaid'],
                datasets: [{
                    label: '',
                    data: [<?php echo $data['totalCodOrders']; ?>, <?php echo $data['totalPrepaidOrders']; ?>],
                    backgroundColor: [
                        'rgb(166,206,57)',
                        'rgb(47, 116, 181)'
                    ],
                    hoverOffset: 4
                }]
            },
            options: {
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                var label = context.dataset.label || '';
                                if (context.parsed.y !== null) {
                                    label += ' ' + context.label + ' - ' + context.parsed;
                                }
                                return label;
                            }
                        }
                    },
                    legend: {
                        display: true,
                        labels: {
                            color: '#000000'
                        }
                    }
                },
                responsive: true,
                maintainAspectRatio: false,

            },
        });
    </script>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
@endsection
