<?php
// ---------- DATABASE CONNECTION ----------
$host = "localhost";
$user = "root";
$pass = "";
$db = "bike_rental";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("DB Connection Failed: " . mysqli_connect_error());
}

// ---------- INSERT RENTAL ----------
$success_message = "";

if (isset($_POST['submit'])) {
    $name = $_POST['customer_name'];
    $phone = $_POST['phone'];
    $bike_id = $_POST['bike_id'];
    $rent_date = $_POST['rent_date'];
    $rent_time = isset($_POST['rent_time']) ? $_POST['rent_time'] : '00:00:00';
    $return_date = $_POST['return_date'];
    $return_time = isset($_POST['return_time']) ? $_POST['return_time'] : '00:00:00';

    // Check bike availability
    $check = mysqli_query($conn, "SELECT * FROM bikes WHERE id='$bike_id'");
    $bike = mysqli_fetch_assoc($check);

    if ($bike['availability'] > 0) {
        // Calculate duration in days
        $diff = strtotime($return_date) - strtotime($rent_date);
        $days = ceil($diff / (60*60*24));
        if ($days < 1) $days = 1; // minimum 1 day

        $total_amount = $days * $bike['price_per_day'];

        // Insert rental
        mysqli_query($conn, "INSERT INTO rentals 
            (customer_name, phone, selected_bike, rent_date, rent_time, return_date, return_time, total_amount)
            VALUES ('$name','$phone','$bike_id','$rent_date','$rent_time','$return_date','$return_time','$total_amount')");

        // Reduce availability
        mysqli_query($conn, "UPDATE bikes SET availability = availability - 1 WHERE id='$bike_id'");

        // Success message
        $success_message = "Bike rented successfully! Total: ₹$total_amount";

        // Redirect to clear POST
        header("Location: bike_rental.php?success=" . urlencode($success_message));
        exit();
    } else {
        $success_message = "Sorry! This bike is not available.";
    }
}

// Check for redirect success message
if(isset($_GET['success'])) {
    $success_message = $_GET['success'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Bike Rental System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h2 class="text-center mb-4">Bike Rental Registration</h2>

    <div class="card p-4 shadow-lg">
        <form method="POST">

            <div class="mb-3">
                <label>Customer Name</label>
                <input type="text" name="customer_name" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Phone Number</label>
                <input type="text" name="phone" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Select Bike</label>
                <select name="bike_id" class="form-select" required id="bike_select">
                    <option value="">-- Choose Available Bike --</option>
                    <?php
                    $bikes = mysqli_query($conn, "SELECT * FROM bikes WHERE availability>0");
                    while ($b = mysqli_fetch_assoc($bikes)) {
                        echo "<option value='{$b['id']}' 
                        data-from='{$b['available_from']}' 
                        data-to='{$b['available_to']}' 
                        data-price='{$b['price_per_day']}'>
                        {$b['bike_name']} ({$b['bike_type']}) - ₹{$b['price_per_day']}/day - Available: {$b['availability']}
                        </option>";
                    }
                    ?>
                </select>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Rent Date</label>
                    <input type="date" name="rent_date" class="form-control" id="rent_date" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Rent Time</label>
                    <input type="time" name="rent_time" class="form-control" id="rent_time" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label>Return Date</label>
                    <input type="date" name="return_date" class="form-control" id="return_date" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Return Time</label>
                    <input type="time" name="return_time" class="form-control" id="return_time" required>
                </div>
            </div>

            <button class="btn btn-primary w-100" name="submit">Rent Bike</button>
        </form>
    </div>

    <hr class="my-4">
    <h3 class="text-center mb-3">Rental Records</h3>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Bike</th>
                <th>Rent Date</th>
                <th>Rent Time</th>
                <th>Return Date</th>
                <th>Return Time</th>
                <th>Total (₹)</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $records = mysqli_query($conn, 
                "SELECT rentals.*, bikes.bike_name 
                 FROM rentals 
                 JOIN bikes ON rentals.selected_bike = bikes.id 
                 ORDER BY rentals.id DESC");
            while ($r = mysqli_fetch_assoc($records)) {
                echo "<tr>
                        <td>{$r['id']}</td>
                        <td>{$r['customer_name']}</td>
                        <td>{$r['phone']}</td>
                        <td>{$r['bike_name']}</td>
                        <td>{$r['rent_date']}</td>
                        <td>".date("h:i A", strtotime($r['rent_time']))."</td>
                        <td>{$r['return_date']}</td>
                        <td>".date("h:i A", strtotime($r['return_time']))."</td>
                        <td>{$r['total_amount']}</td>
                      </tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<script>
// Set min date to today
const today = new Date().toISOString().split('T')[0];
document.getElementById('rent_date').setAttribute('min', today);
document.getElementById('return_date').setAttribute('min', today);

// Update min/max times based on selected bike
const bikeSelect = document.getElementById('bike_select');
const rentTime = document.getElementById('rent_time');
const returnTime = document.getElementById('return_time');

bikeSelect.addEventListener('change', ()=>{
    const option = bikeSelect.selectedOptions[0];
    rentTime.min = option.dataset.from;
    rentTime.max = option.dataset.to;
    returnTime.min = option.dataset.from;
    returnTime.max = option.dataset.to;
});

// Show popup on successful rental
<?php if($success_message != ""): ?>
    alert("<?= addslashes($success_message) ?>");
<?php endif; ?>
</script>

</body>
</html>
