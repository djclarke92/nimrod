<?php
//--------------------------------------------------------------------------------------
//
//	Nimrod Website
//	Copyright (c) 2015 Dave Clarke
//
//--------------------------------------------------------------------------------------
include_once( "common.php" );

if ( !isset($_SESSION['us_AuthLevel']) )
{	// access not via main page - access denied
    func_unauthorisedaccess();
    return;
}


function func_clear_il_array( &$il_array )
{
	$il_array['il_LinkNo'] = 0;
	$il_array['il_InDeviceNo'] = "";
	$il_array['il_InChannel'] = "";
	$il_array['il_OutDeviceNo'] = "";
	$il_array['il_OutChannel'] = "";
	$il_array['il_EventType'] = "";
	$il_array['il_OnPeriod'] = "";
	$il_array['il_VsdFrequency'] = "";
	$il_array['co_ConditionNo'] = 0;
	$il_array['co_LinkDeviceNo'] = "";
	$il_array['co_LinkChannel'] = "";
	$il_array['co_LinkTest'] = "";
	$il_array['co_LinkValue'] = "";
	$il_array['il_InFilterIOName'] = "";
	$il_array['il_OutFilterIOName'] = "";
	$il_array['error_msg'] = "";
	$il_array['info_msg'] = "";
}

function func_check_il_array( &$il_array )
{
	$il_array['error_msg'] = "";
	$il_array['info_msg'] = "";
	
	if ( $il_array['il_InDeviceNo'] == "" )
	{
		$il_array['error_msg'] = "You must select an Input Device.";
		return false;
	}
	else if ( $il_array['il_OutDeviceNo'] == "" )
	{
		$il_array['error_msg'] = "You must select an Output Device.";
		return false;
	}
	else if ( $il_array['il_InChannel'] < 0 || $il_array['il_InChannel'] > 15 )
	{
		$il_array['error_msg'] = "You must select the In Channel (1-16).";
		return false;
	}
	else if ( $il_array['il_OutChannel'] < 0 || $il_array['il_OutChannel'] > 15 )
	{
		$il_array['error_msg'] = "You must select the Out Channel (1-16).";
		return false;
	}
	else if ( $il_array['il_EventType'] === "" )
	{
		$il_array['error_msg'] = "The must select the Event Type.";
		return false;
	}
	else if ( $il_array['il_OnPeriod'] < 0 )
	{
		$il_array['error_msg'] = "The On Period must be >= zero.";
		return false;
	}
	else if ( $il_array['il_VsdFrequency'] < -50 || $il_array['il_VsdFrequency'] > 50 )
	{
		$il_array['error_msg'] = "The Vsd Frequency must be between -50 and 50 Hz.";
		return false;
	}
	else if ( $il_array['co_LinkDeviceNo'] == 0 && ($il_array['co_LinkTest'] != "" || $il_array['co_LinkValue'] != "") )
	{
	    $il_array['error_msg'] = sprintf( "The Condition Link Device must be selected '%s'.", $il_array['co_LinkDeviceNo'] );
	    return false;
	}
	else if ( $il_array['co_LinkDeviceNo'] >= 0 && $il_array['co_LinkTest'] == "" )
	{
	    $il_array['error_msg'] = "The Condition Link Test must be selected.";
	    return false;
	}
	else if ( $il_array['co_LinkDeviceNo'] >= 0 && $il_array['co_LinkValue'] == "" )
	{
	    $il_array['error_msg'] = "The Condition Link Value must be entered.";
	    return false;
	}
	
	return true;
}


function func_get_ioname( $dd_list, $de_no, $ch, $in )
{
	$name = "?";
	
	foreach ( $dd_list as $dd )
	{
		if ( $in && $dd['de_DeviceNo'] == $de_no && $dd['di_IOChannel'] == $ch )
		{
			$name = $dd['di_IOName'];
			break;
		}
		else if ( !$in && $dd['de_DeviceNo'] == $de_no && $dd['di_IOChannel'] == $ch )
		{
			$name = $dd['di_IOName'];
			break;
		}
	}
	
	return $name;
}



$il_array = array();
func_clear_il_array( $il_array );

$new_iolink = false;
$new_condition = false;

$ddi_list = $db->GetIOAddresses( true, false );
$ddo_list = $db->GetIOAddresses( false, true );

$ddic_list = $ddi_list;
$timer_device_no = $db->GetTimerDeviceNo();

if ( isset( $_GET['LinkNo']) )
	$il_array['il_LinkNo'] = $_GET['LinkNo'];
if ( isset( $_POST['il_LinkNo']) )
	$il_array['il_LinkNo'] = $_POST['il_LinkNo'];
if ( isset( $_POST['co_ConditionNo']) )
    $il_array['co_ConditionNo'] = $_POST['co_ConditionNo'];
if ( isset( $_POST['il_InDeviceNo']) )
{
	$il_array['il_InDeviceNo'] = intval($_POST['il_InDeviceNo']);
	$il_array['il_InChannel'] = intval(substr($_POST['il_InDeviceNo'],3)) - 1;
}
if ( isset( $_POST['il_OutDeviceNo']) )
{
	$il_array['il_OutDeviceNo'] = intval($_POST['il_OutDeviceNo']);
	$il_array['il_OutChannel'] = intval(substr($_POST['il_OutDeviceNo'],3)) - 1;
}
if ( isset( $_POST['il_EventType']) )
	$il_array['il_EventType'] = func_get_eventtype($_POST['il_EventType']);
if ( isset( $_POST['il_OnPeriod']) )
	$il_array['il_OnPeriod'] = func_get_duration( $_POST['il_OnPeriod'] );
if ( isset( $_POST['il_VsdFrequency']) )
	$il_array['il_VsdFrequency'] = $_POST['il_VsdFrequency'];
if ( isset( $_POST['co_LinkDeviceNo']) && strlen($_POST['co_LinkDeviceNo']) > 0 )
{
	$il_array['co_LinkDeviceNo'] = intval($_POST['co_LinkDeviceNo']);
	$il_array['co_LinkChannel'] = intval(substr($_POST['co_LinkDeviceNo'],3)) - 1;
}
if ( isset( $_POST['co_LinkTest']) )
	$il_array['co_LinkTest'] = $_POST['co_LinkTest'];
if ( isset( $_POST['co_LinkValue']) )
{
	if ( $il_array['co_LinkDeviceNo'] == $timer_device_no )
		$il_array['co_LinkValue'] = intval(substr($_POST['co_LinkValue'],0,2)) * 60 + intval(substr($_POST['co_LinkValue'],3,2));
	else
		$il_array['co_LinkValue'] = $_POST['co_LinkValue'];
}
if ( isset($_POST['il_InFilter']) )
	$il_array['il_InFilterIOName'] = $_POST['il_InFilter'];
if ( isset($_POST['il_OutFilter']) )
	$il_array['il_OutFilterIOName'] = $_POST['il_OutFilter'];


if ( isset($_GET['LinkNo']) )
{
    if ( $_GET['LinkNo'] == 0 )
    {
        $new_iolink = true;
    }
	else if ( ($line=$db->GetFields( 'iolinks', 'il_LinkNo', $il_array['il_LinkNo'], "il_InDeviceNo,il_InChannel,il_OutDeviceNo,il_OutChannel,il_EventType,il_OnPeriod,il_VsdFrequency" )) !== false )
	{	// success
		$il_array['il_InDeviceNo'] = $line[0];
		$il_array['il_InChannel'] = $line[1];
		$il_array['il_OutDeviceNo'] = $line[2];
		$il_array['il_OutChannel'] = $line[3];
		$il_array['il_EventType'] = $line[4];
		$il_array['il_OnPeriod'] = $line[5];
		$il_array['il_VsdFrequency'] = $line[6];

		$il_array['co_ConditionNo'] = 0;
		$il_array['co_LinkDeviceNo'] = "";
		$il_array['co_LinkChannel'] = "";
		$il_array['co_LinkTest'] = "";
		$il_array['co_LinkValue'] = "";
		
		if ( $il_array['il_OnPeriod'] == 0 )
			$il_array['il_OnPeriod'] = "";
	}
	else
	{
		$il_array['error_msg'] = sprintf( "Failed to read iolinks table for LinkNo=%d", $il_array['il_LinkNo'] );
	}
}

if ( isset($_GET['ConditionNo']) )
{
    $il_array['co_ConditionNo'] = $_GET['ConditionNo'];
    
    if ( ($line=$db->GetFields( 'conditions', 'co_ConditionNo', $il_array['co_ConditionNo'], "co_LinkDeviceNo,co_LinkChannel,co_LinkTest,co_LinkValue" )) !== false )
    {	// success
        $il_array['co_LinkDeviceNo'] = $line[0];
        $il_array['co_LinkChannel'] = $line[1];
        $il_array['co_LinkTest'] = $line[2];
		if ( $il_array['co_LinkDeviceNo'] == $timer_device_no )
			$il_array['co_LinkValue'] = sprintf( "%02d:%02d", intval($line[3]/60), $line[3] - intval($line[3]/60)*60 );
		else
	        $il_array['co_LinkValue'] = $line[3];

        if ( $il_array['co_LinkDeviceNo'] == 0 )
            $il_array['co_LinkValue'] = "";
    }
    else
    {
        $il_array['error_msg'] = sprintf( "Failed to read conditions table for ConditionNo=%d", $il_array['co_ConditionNo'] );
    }
}


if ( isset($_POST['DeleteCondition']) )
{
    $il_array['co_ConditionNo'] = $_POST['co_ConditionNo'];
    
    if ( $db->DeleteConditions( $il_array['co_ConditionNo'] ) )
    {
        $il_array['info_msg'] = sprintf( "Condition deleted" );
        //$new_iolink = false;
        //func_clear_il_array( $il_array );
        
        $il_array['co_ConditionNo'] = 0;
        $il_array['co_LinkDeviceNo'] = "";
        $il_array['co_LinkChannel'] = "";
        $il_array['co_LinkTest'] = "";
        $il_array['co_LinkValue'] = "";
    }
    else
    {
        $il_array['error_msg'] = sprintf( "Failed to delete condition with ConditionNo=%d", $il_array['co_ConditionNo'] );
    }
}
else if ( isset($_POST['DeleteIOLink']) )
{
	$il_array['il_LinkNo'] = $_POST['il_LinkNo'];
	
	if ( $db->DeleteIOLinks( $il_array['il_LinkNo'] ) )
	{
		$il_array['info_msg'] = sprintf( "IOLink deleted" );
		$new_iolink = false;
		func_clear_il_array( $il_array );
	}
	else 
	{
		$il_array['error_msg'] = sprintf( "Failed to delete iolink with LinkNo=%d", $il_array['il_LinkNo'] );
	}
}
else if ( isset($_POST['NewIOLink']) || isset($_POST['UpdateIOLink']) )
{
	if ( isset($_POST['NewIOLink']) )
	{
	    $new_iolink = true;
		$il_array['il_LinkNo'] = 0;
	}
	
	if ( func_check_il_array( $il_array ) )
	{
		if ( $db->UpdateIOLinksTable( $il_array['il_LinkNo'], $il_array['il_InDeviceNo'], $il_array['il_InChannel'], $il_array['il_OutDeviceNo'],
			$il_array['il_OutChannel'], $il_array['il_EventType'], $il_array['il_OnPeriod'], $il_array['il_VsdFrequency'] ) )
		{	// success
		    if ( $new_iolink )
    		    $il_array['info_msg'] = "New iolink saved successfully.";
		    else
		        $il_array['info_msg'] = "Updated iolink saved successfully.";
		    
                
            if ( $il_array['co_LinkDeviceNo'] != "" )
	        {  // save the new condition
	            if ( $db->UpdateConditionsTable( $il_array['co_ConditionNo'], $il_array['il_LinkNo'], $il_array['co_LinkDeviceNo'], $il_array['co_LinkChannel'], $il_array['co_LinkTest'], $il_array['co_LinkValue'] ) )
	            {  // success
	                if ( $new_iolink )
	                    $il_array['info_msg'] = "New iolink/condition saved successfully.";
	                else
	                    $il_array['info_msg'] = "Updated iolink/condition saved successfully.";
	                        
	                //$new_iolink = false;
	                //func_clear_il_array( $il_array );
	            }
	            else
	            {
	                $il_array['error_msg'] = sprintf( "Failed to add condition record" );
	            }
	        }
		    else
		    {
    		    $new_iolink = false;
	   		    func_clear_il_array( $il_array );
		    }
		}
		else
		{
			$il_array['error_msg'] = sprintf( "Failed to update IOLink record %d", $il_array['il_LinkNo'] );
		}
	}
}
else if ( isset($_POST['NewCondition']) || isset($_POST['UpdateCondition']) )
{
    if ( isset($_POST['NewCondition']) )
    {
        $new_condition = true;
        $il_array['co_ConditionNo'] = 0;
    }
    
    if ( func_check_il_array( $il_array ) )
    {
        $co_list = $db->ReadConditionsTable( $il_array['il_LinkNo'] );
        
        if ( $new_condition && $db->ConditionExists( $il_array['il_LinkNo'], $il_array['co_LinkDeviceNo'], $il_array['co_LinkChannel'] ) )
        {
            $il_array['error_msg'] = sprintf( "The condition record already exists" );
        }
        else if ( $il_array['co_LinkDeviceNo'] == 0 )
        {
            $il_array['error_msg'] = "The Condition Device, Test and Value must be entered.";
        }
        else if ( count($co_list) >= MAX_CONDITIONS )
        {
            $il_array['error_msg'] = sprintf( "The maximum of %d conditions already exist for this iolink", MAX_CONDITIONS );
        }
        else if ( $db->UpdateConditionsTable( $il_array['co_ConditionNo'], $il_array['il_LinkNo'], $il_array['co_LinkDeviceNo'], $il_array['co_LinkChannel'], $il_array['co_LinkTest'], $il_array['co_LinkValue'] ) )
        {  // success
            if ( $new_condition )
                $il_array['info_msg'] = "New iolink/condition saved successfully.";
            else
                $il_array['info_msg'] = "Updated iolink/condition saved successfully.";
                
			if ( $il_array['co_LinkDeviceNo'] == $timer_device_no )
			{
				$il_array['co_LinkValue'] = sprintf( "%02d:%02d", intval($il_array['co_LinkValue']/60), $il_array['co_LinkValue'] - intval($il_array['co_LinkValue']/60)*60 );
			}
            //$new_condition = false;
            //func_clear_il_array( $il_array );
        }
        else
        {
            $il_array['error_msg'] = sprintf( "Failed to add condition record" );
        }
    }
}
else if ( isset($_POST['ClearIOLink']) )
{
	func_clear_il_array( $il_array );
}


$il_list = $db->ReadIOLinksTable();
$co_list = $db->ReadConditionsTable( $il_array['il_LinkNo'] );


?>

<div class="container" style="margin-top:30px">

    <!-- *************************************************************************** -->
	<div class="row">

		<div class="col-sm-5 mb-2">
			<h3>IO Links</h3>
		</div>
		<div class="col-sm-1">
			<a href='#iolinkslist' data-toggle='collapse' class='small'><i>Hide/Show</i></a>
        </div>
			
	</div>

	<div id="iolinkslist" class="collapse <?php ($new_iolink  || $new_condition || $il_array['il_LinkNo'] != 0 ? printf("") : printf("show"))?>">

    <!-- *************************************************************************** -->
	<div class="row">

		<div class="col-sm-7">
			<?php
			if ( $il_array['error_msg'] != "" )
			    printf( "<p class='text-danger'>%s</p>", $il_array['error_msg'] );
		    else if ( $il_array['info_msg'] != "" )
		        printf( "<p class='text-info'>%s</p>", $il_array['info_msg'] );
		    ?>
		</div>
	</div>

	<div class="row">

		<div class="col-sm-2">
		    
            <?php 
            if ( $_SESSION['us_AuthLevel'] == SECURITY_LEVEL_ADMIN )
                printf( "<a href='?LinkNo=0'>Add New IOLink</a>" );
			?>
		</div>
	</div>

	<div class='row mb-2 align-items-center'>
		<div class='col-sm-1'>
			<?php
			printf( "Input" );
			?>
		</div>
		<div class='col-sm-2'>
			<?php
		    printf( "<select size='1' class='form-control custom-select' name='il_InFilter' id='il_InFilter'>" );
		    printf( "<option></option>" );
		    foreach ( $ddi_list as $dd )
		    {
				printf( "<option %s>%s</option>", ($dd['di_IOName'] == $il_array['il_InFilterIOName'] ? "selected" : ""), $dd['di_IOName'] );
			}
			printf("</select>");
			?>
		</div>
		<div class='col-sm-1'>
			<?php
			printf( "Output" );
			?>
		</div>
		<div class='col-sm-2'>
			<?php
		    printf( "<select size='1' class='form-control custom-select' name='il_OutFilter' id='il_OutFilter'>" );
		    printf( "<option></option>" );
		    foreach ( $ddo_list as $dd )
		    {
				printf( "<option %s>%s</option>", ($dd['di_IOName'] == $il_array['il_OutFilterIOName'] ? "selected" : ""), $dd['di_IOName'] );
			}
			printf("</select>");
           ?>
		</div>
		<div class='col-sm-1'>
			<button type='submit' class='btn btn-outline-dark' name='Refresh' id='Refresh'>Filter</button>
		</div>
	</div>

	<div class="row">

		<div class="col-sm-7">

			<table class='table table-striped'>
    		<thead class="thead-light">
              <tr>
              <th>Output Name</th>
              <th>On Period</th>
			  <th>Frequency</th>
              <th>Event Type</th>
              <th>Input Name</th>
              </tr>
            </thead>
            <tbody>
            <?php 
            foreach ( $il_list as $info )
            {
				$ok = true;
				$in_ioname = func_get_ioname( $ddi_list, $info['il_InDeviceNo'], $info['il_InChannel'], true );
				$out_ioname = func_get_ioname( $ddo_list, $info['il_OutDeviceNo'], $info['il_OutChannel'], false );
				if ( $il_array['il_InFilterIOName'] != "" && $in_ioname != $il_array['il_InFilterIOName'] )
					$ok = false;
				if ( $il_array['il_OutFilterIOName'] != "" && $out_ioname != $il_array['il_OutFilterIOName'] )
					$ok = false;

				if ( $ok )
				{
        	    	printf( "<tr>" );
            	
            		printf( "<td><a href='?LinkNo=%d'>%s</a></td>", $info['il_LinkNo'], $out_ioname );
            		printf( "<td><a href='?LinkNo=%d'>%s</a></td>", $info['il_LinkNo'], func_get_on_period( $info['il_OnPeriod'] ) );
            		printf( "<td><a href='?LinkNo=%d'>%s</a></td>", $info['il_LinkNo'], $info['il_VsdFrequency'] );
            		printf( "<td><a href='?LinkNo=%d'>%s</a></td>", $info['il_LinkNo'], func_get_eventtype_desc( $info['il_EventType'] ) );
            		printf( "<td><a href='?LinkNo=%d'>%s</a></td>", $info['il_LinkNo'], $in_ioname );
            
            		printf( "</tr>" );
				}
            }
            ?>
            </tbody>
            </table>

            <?php 
            if ( $_SESSION['us_AuthLevel'] == SECURITY_LEVEL_ADMIN )
                printf( "<p><a href='?LinkNo=0'>Add New IOLink</a></p>" );
            ?>
            
        </div>
    </div>
    </div>

    <?php
    if ( $il_array['il_LinkNo'] != 0 || $new_iolink )
    {
    ?>

    <!-- *************************************************************************** -->
	<div class="row align-items-center">

		<div class="col-sm-6">
			<h3>IO Links Detail</h3>

			<?php
			if ( $il_array['error_msg'] != "" )
			    printf( "<p class='text-danger'>%s</p>", $il_array['error_msg'] );
		    else if ( $il_array['info_msg'] != "" )
		        printf( "<p class='text-info'>%s</p>", $il_array['info_msg'] );
			
		    printf( "<div class='row align-items-center'>" );
		    printf( "<div class='col-sm-3'>" );
		    printf( "<label for='il_InDeviceNo'>In: </label>" );
		    printf( "</div>" );
		    printf( "<div class='col'>" );
		    printf( "<select size='1' class='form-control custom-select' name='il_InDeviceNo' id='il_InDeviceNo'>" );
		    printf( "<option></option>" );
		    foreach ( $ddi_list as $dd )
		    {
		        $sel = "";
		        if ( $dd['de_DeviceNo'] == $il_array['il_InDeviceNo'] && $dd['di_IOChannel'] == $il_array['il_InChannel'] )
		            $sel = "selected";
	            printf( "<option %s>%02d.%02d %s</option>", $sel, $dd['de_DeviceNo'], $dd['di_IOChannel']+1, $dd['di_IOName'] );
		    }
	        printf( "</select>" );
	        printf( "</div>" );
		    printf( "</div>" );

		    printf( "<div class='row align-items-center'>" );
		    printf( "<div class='col-sm-3'>" );
		    printf( "<label for='il_EventType'>Event: </label>" );
		    printf( "</div>" );
		    printf( "<div class='col'>" );
		    printf( "<select class='form-control custom-select' name='il_EventType' id='il_EventType' size='1'>" );
			printf( "<option> " );
			$et = 0;
			foreach ( $_SESSION['E_ETD'] as $etd )
			{
		    	printf( "<option %s>%s</option>", ($il_array['il_EventType'] == $et && $il_array['il_EventType'] !== "" ? "selected" : ""), $etd );
				$et += 1;
			}
		    printf( "</select>" );
		    printf( "</div>" );
		    printf( "</div>" );
		    
		    printf( "<div class='row align-items-center'>" );
		    printf( "<div class='col-sm-3'>" );
		    printf( "<label for='il_OutDeviceNo'>Out: </label>" );
		    printf( "</div>" );
		    printf( "<div class='col'>" );
		    printf( "<select class='form-control custom-select' name='il_OutDeviceNo' id='il_OutDeviceNo' size='1'>" );
		    printf( "<option>" );
		    foreach ( $ddo_list as $dd )
		    {
		        $sel = "";
		        if ( $dd['de_DeviceNo'] == $il_array['il_OutDeviceNo'] && $dd['di_IOChannel'] == $il_array['il_OutChannel'] )
		            $sel = "selected";
		        printf( "<option %s>%02d.%02d %s</option>", $sel, $dd['de_DeviceNo'], $dd['di_IOChannel']+1, $dd['di_IOName'] );
		    }
		    printf( "</select>" );
		    printf( "</div>" );
		    printf( "</div>" );
		    
			printf( "<div class='row align-items-center'>" ); 
			printf( "<div class='col-sm-3'>" );
    		printf( "<label for='il_OnPeriod'>On Period: </label>" );
    		printf( "</div>" );
    		printf( "<div class='col-sm-2'>" );
    		printf( "<input type='text' class='form-control' size='6' name='il_OnPeriod' id='il_OnPeriod' value='%s'>", func_get_on_period($il_array['il_OnPeriod']) );
    		printf( "</div>" );
     		printf( "<div class='col'>" );
    		printf( "(xx s, xx.x m, xx.x h)" );
    		printf( "</div>" );
   			printf( "</div>" );
    		
			printf( "<div class='row align-items-center'>" ); 
			printf( "<div class='col-sm-3'>" );
    		printf( "<label for='il_VsdFrequency'>Vsd Frequency: </label>" );
    		printf( "</div>" );
    		printf( "<div class='col-sm-2'>" );
    		printf( "<input type='text' class='form-control' size='6' name='il_VsdFrequency' id='il_VsdFrequency' value='%.1f'>", $il_array['il_VsdFrequency'] );
    		printf( "</div>" );
     		printf( "<div class='col'>" );
    		printf( "(Hz, negative for backward)" );
    		printf( "</div>" );
	   		printf( "</div>" );
    		
    		printf( "<div class='card bg-light'>" );
    		printf( "<div class='card-body'>" );
    		
    		printf( "<div class='row align-items-center'>" );
    		printf( "<div class='col'>" );

    		printf( "<table class='table table-striped table-bordered'>" );
    		printf( "<thead>" );
    		printf( "<tr>" );
    		printf( "<th>Conditions %s</th>", (count($co_list) == 0 ? " (none)" : "") );
    		printf( "</tr>" );
    		printf( "</thead>" );
    		printf( "<tbody>" );
    		
    		foreach ( $co_list as $co )
    		{
    		    printf( "<tr>" );
    		    $sel = "";
    		    if ( $co['co_ConditionNo'] == $il_array['co_ConditionNo'] )
    		        $sel = "selected";
				$value = $co['co_LinkValue'];
				if ( $co['co_LinkDeviceNo'] == $timer_device_no )
				{
					$value = sprintf( "%02d:%02d", intval($value/60), $value - intval($value/60)*60 );
					printf( "<td><a href='?ConditionNo=%d&LinkNo=%d'>%02d.%02d %s %s %s</a></td>", $co['co_ConditionNo'], $il_array['il_LinkNo'], $co['co_LinkDeviceNo'], $co['co_LinkChannel']+1, 
						$co['di_IOName'], $co['co_LinkTest'], $value );
				}
				else
				{
	   		        printf( "<td><a href='?ConditionNo=%d&LinkNo=%d'>%02d.%02d %s %s %.1f</a></td>", $co['co_ConditionNo'], $il_array['il_LinkNo'], $co['co_LinkDeviceNo'], $co['co_LinkChannel']+1, 
   			            $co['di_IOName'], $co['co_LinkTest'], $value );
				}
   		        printf( "<tr>" );
    		}
    		printf( "</tbody>" );
    		printf( "</table>" );
    		printf( "</div>" );
    		printf( "</div>" );
    		
    		
    		printf( "<div class='row align-items-center'>" );
    		printf( "<div class='col-sm-3'>" );
    		printf( "<label for='co_LinkDeviceNo'>Condition Link: </label>" );
    		printf( "</div>" );
    		printf( "<div class='col'>" );
    		printf( "<select class='form-control custom-select' name='co_LinkDeviceNo' id='co_LinkDeviceNo' size='1'>" );
    		printf( "<option></option>" );
    		foreach ( $ddic_list as $dd )
    		{
    		    $sel = "";
    		    if ( $dd['de_DeviceNo'] == $il_array['co_LinkDeviceNo'] && $dd['di_IOChannel'] == $il_array['co_LinkChannel'] && $il_array['co_LinkDeviceNo'] != "" )
				{
    		        $sel = "selected";
				}
    		    printf( "<option %s>%02d.%02d %s</option>", $sel, $dd['de_DeviceNo'], $dd['di_IOChannel']+1, $dd['di_IOName'] );
    		}
    		printf( "</select>" );
    		printf( "</div>" );
    		printf( "</div>" );
    		
    		printf( "<div class='row align-items-center'>" );
    		printf( "<div class='col-sm-3'>" );
    		printf( "<label for='co_LinkTest'>Operator: </label>" );
    		printf( "</div>" );
    		printf( "<div class='col'>" );
    		printf( "<select class='form-control custom-select' name='co_LinkTest' id='co_LinkTest' size='1'>" );
    		printf( "<option></option>" );
    		foreach ( $_SESSION['link_tests'] as $dd )
    		{
    		    $sel = "";
    		    if ( $dd == $il_array['co_LinkTest'] )
				{
    		        $sel = "selected";
				}
    		    printf( "<option %s>%s</option>", $sel, $dd );
    		}
    		printf( "</select>" );
    		if ( strstr( $il_array['co_LinkTest'], "/" ) !== false )
    		{
    		    printf( " (Invert State)" );
    		}
    		printf( "</div>" );
    		printf( "</div>" );
    		
    		printf( "<div class='row align-items-center'>" );
    		printf( "<div class='col-sm-3'>" );
    		printf( "<label for='co_LinkValue'>Value: </label>" );
    		printf( "</div>" );
    		printf( "<div class='col-sm-3'>" );
    		printf( "<input type='text' class='form-control' size='4' name='co_LinkValue' id='co_LinkValue' value='%s'>", $il_array['co_LinkValue'] );
    		printf( "</div>" );
    		printf( "<div class='col'>" );
			printf( "(nn.n or hh:mm)" );
    		printf( "</div>" );
    		printf( "</div>" );
    		
    		printf( "<div class='row mt-2 align-items-center'>" );
    		printf( "<div class='col'>" );
    		printf( "<button type='submit' class='btn btn-outline-dark' name='NewCondition' id='NewCondition' %s>New Condition</button>", ($il_array['il_LinkNo'] == 0 || func_disabled_non_admin() != "" ? "disabled" : "") );
    		printf( "&nbsp;&nbsp;" );
    		printf( "<button type='submit' class='btn btn-outline-dark' name='UpdateCondition' id='UpdateCondition' %s>Update Condition</button>", 
				($il_array['il_LinkNo'] == 0 || $il_array['co_LinkDeviceNo'] == 0 || func_disabled_non_admin() != "" ? "disabled" : "") );
    		printf( "&nbsp;&nbsp;" );
    		$onclick = sprintf( "return confirm(\"Are you sure you want to delete condition #%s ?\")", $il_array['co_ConditionNo'] );
    		printf( "<button type='submit' class='btn btn-outline-dark' name='DeleteCondition' id='DeleteCondition' onclick='%s' %s>Delete Condition</button>", $onclick, 
				($il_array['co_ConditionNo'] == 0 || func_disabled_non_admin() != "" ? "disabled" : "") );
    		printf( "</div>" );
    		printf( "</div>" );
    		
    		printf( "</div>" );   // card body end
    		printf( "</div>" );   // card end
    		
    		printf( "<div class='row mb-2 mt-2 align-items-center'>" );
    		printf( "<div class='col'>" );
    		printf( "<input type='hidden' name='il_LinkNo' value='%d'>", $il_array['il_LinkNo'] );
    		printf( "<input type='hidden' name='co_ConditionNo' value='%d'>", $il_array['co_ConditionNo'] );
    		printf( "<button type='submit' class='btn btn-outline-dark' name='UpdateIOLink' id='UpdateIOLink' %s>Update</button>", ($il_array['il_LinkNo'] == 0 || func_disabled_non_admin() != "" ? "disabled" : "") );
    		printf( "&nbsp;&nbsp;" );
    		printf( "<button type='submit' class='btn btn-outline-dark' name='NewIOLink' id='NewIOLink' %s>New Link</button>", func_disabled_non_admin() );
    		printf( "&nbsp;&nbsp;" );
    		$onclick = sprintf( "return confirm(\"Are you sure you want to delete iolink for device %s ?\")", $il_array['il_InDeviceNo'] );
    		printf( "<button type='submit' class='btn btn-outline-dark' name='DeleteIOLink' id='DeleteIOLink' onclick='%s' %s>Delete Link</button>", $onclick, ($il_array['il_LinkNo'] == 0 || func_disabled_non_admin() != "" ? "disabled" : "") );
    		printf( "&nbsp;&nbsp;" );
    		printf( "<button type='submit' class='btn btn-outline-dark' name='ClearIOLink' id='ClearIOLink'>Clear</button>" );
    		printf( "</div>" );
    		printf( "</div>" );
    		
            ?>

		</div>
	</div>

    <?php
    }
    ?>

</div>

<?php 
?>

