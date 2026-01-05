<?php
// made by dcs0

// --- CONFIGURATION ---
$ha_url = "http://192.168.1.26:8123"; // Your Home Assistant server
$token = "token"; // your long lived access token


// List the entities you want to control here
// should work with any binary switch type thing like cover, light or switch entities
$devices = [
    'light.domokos_szoba_lampa' => 'Room Light',
    'light.domokos_olvasolampa_l1' => 'Bedside Lamp'
];
// ---------------------

header("Content-Type: text/xml");

// api stuff
function callHA($endpoint, $data = null) {
    global $ha_url, $token;
    $ch = curl_init($ha_url . "/api/" . $endpoint);
    $headers = [
        "Authorization: Bearer $token",
        "Content-Type: application/json"
    ];
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    if ($data) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $response = curl_exec($ch);
    curl_close($ch);
    return json_decode($response, true);
}

// buttonpress
if (isset($_GET['action']) && isset($_GET['entity'])) {
    $entity = $_GET['entity'];

    // toggle entity
    $payload = ["entity_id" => $entity];
    callHA("services/homeassistant/toggle", $payload);

    // Redirect back to the main menu immediately to show updated state
    $myself = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'];
    echo "<CiscoIPPhoneExecute><ExecuteItem URL=\"{$myself}\"/></CiscoIPPhoneExecute>";
    exit;
}

// build xml menu
echo "<?xml version=\"1.0\"?>";
?>
<CiscoIPPhoneMenu>
    <Title>Home Assistant</Title>
    <Prompt>Select device to toggle</Prompt>
<?php
    foreach ($devices as $entity_id => $friendly_name) {
        // Get State
        $state_data = callHA("states/" . $entity_id);
        $state = $state_data['state'] ?? 'unknown';
        
        // Determine Logic
        $is_active = ($state === 'on' || $state === 'open');
        
        // show the state of the entity
        if ($is_active) {
            $display_name = "● " . $friendly_name; 
        } else {
            $display_name = "○ " . $friendly_name;
        }

        echo "<MenuItem>\n";
        echo "  <Name>{$display_name}</Name>\n"; 
        echo "  <URL>http://" . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'] . "?action=toggle&amp;entity={$entity_id}</URL>\n";
        echo "</MenuItem>\n";
    }
    ?>


<SoftKeyItem>
        <Name>Refresh</Name>
        <URL>http://<?php echo $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF']; ?></URL>
        <Position>1</Position>
    </SoftKeyItem>
    <SoftKeyItem>
        <Name>Exit</Name>
        <URL>Key:Services</URL>
        <Position>2</Position>
    </SoftKeyItem>
</CiscoIPPhoneMenu>


