<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        table {
            border-collapse: collapse;
            border-spacing: 0;
            width: 100%;
            border: 1px solid #ddd;
        }

        th,
        td {
            text-align: left;
            padding: 8px;
        }

        tr:nth-child(even) {
            background-color: #f2f2f2
        }
    </style>
</head>

<body>
    
    
    
    {{"Audit report of " .$date}}
    
    @foreach($data as $value)
    <div style="overflow-x:auto;">
    <?php echo "<br>";?>
    
    <?php
            $allscan = json_decode($value['scanned'], true);
            $allmiss = json_decode($value['missing'], true);
            $allextra = json_decode($value['extra'], true);
            $scan = "";
            $miss = "";
            $extr = "";
            foreach ($allscan as $scanned) {
                $scan = $scan . $scanned['awb']. "<br>";
            }
            foreach ($allmiss as $scanned) {
                $miss = $miss . $scanned['awb'] . '=>' . $scanned['status'] . "<br>";
            }
            foreach ($allextra as $scanned) {
                if (isset($scanned['status']) && !isset($scanned['branch'])) {
                    $extr = $extr . $scanned['awb'] . '=>' . $scanned['status'] . "<br>";
                }

                if (isset($scanned['branch']) && !isset($scanned['status'])) {
                    $extr  = $extr . $scanned['awb'] . '=>' . $scanned['branch']  . "<br>";
                }
                if (!isset($scanned['branch']) && !isset($scanned['status'])) {
                    $extr  = $extr . $scanned['awb'] . "<br>";
                }
                if (isset($scanned['branch']) && isset($scanned['status']) && isset($scanned['awb'])) {
                    $extr  = $extr . $scanned['awb'] . '=>' . $scanned['status'] . '=>' . $scanned['branch'] .  "<br>";
                }
            }
            ?>
            
        <table cellspacing="0" cellpadding="0" border="1">
            <tr>
                <th>Branch</th>
                <th>Should be scan</th>
                <th>Actual Scanned</th>
                <th>Missing</th>
                <th>Extra Scan</th>
            </tr>
            <tr>
                <td>{{$value['branch']}}</td>
                <td>{{count($allscan)+count($allmiss)}}</td>
                <td>{{count($allscan)}}</td>
                <td>{{count($allmiss)}}</td>
                <td>{{count($allextra)}}</td>
            </tr>
        </table>
       
       
        <!--<table cellspacing="0" cellpadding="0" border="1">-->
        <!--    <tr>-->
        <!--        <th>Scanned</th>-->
        <!--        <th>Missing</th>-->
        <!--        <th>Extra</th>-->
        <!--    </tr>-->

        <!--    <tr>-->
        <!--        <td style="vertical-align:top;">-->
        <!--            {!! $scan !!}-->
        <!--        </td>-->
        <!--        <td style="vertical-align:top">-->
        <!--            {!! $miss !!}-->
        <!--        </td>-->
        <!--        <td style="vertical-align:top">-->
        <!--            {!! $extr !!}-->
        <!--        </td>-->
        <!--    </tr>-->



        <!--</table>-->

    </div>
    @endforeach
    <?php echo "<br>";?>
    <p style="color:red;"><b>Branch who not submitted audit report.</b></p>
    
            <table cellspacing="0" cellpadding="0" border="1" style="width: 40%;">
            <tr>
                <th>SN.</th>
                <th>Branch</th>
            </tr>
                <?php $i=1;?>
                @foreach($branchNotAudit as $tmp)
            <tr>
                <td>{{$i}}</td>
                <td>{{$tmp}}</td>
            </tr>
            <?php $i++;?>
                @endforeach
        </table>
    
    <p><b>Kindly find the attachment for full report</b></p>


</body>

</html>