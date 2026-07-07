<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("../config/db.php");

if(!isset($_SESSION['user'])){
    header("Location: ../auth/login.php");
    exit();
}

$activities = $conn->query("SELECT * FROM activities ORDER BY id DESC");
$announcements = $conn->query("SELECT * FROM announcements ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>User Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100">

<div class="p-6">

<!-- HEADER -->
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold">
        Welcome <?= $_SESSION['user']['name']; ?> 👋
    </h1>

    <a href="../auth/logout.php" class="text-red-600">Logout</a>
</div>

<!-- HERO -->
<div class="relative h-72 rounded-xl overflow-hidden shadow">

    <img id="slide" class="w-full h-full object-cover">

    <div class="absolute inset-0 bg-black bg-opacity-60 flex items-center justify-center">
        <div class="text-center text-white">
            <h1 class="text-3xl font-bold">Welcome to MSSN</h1>
            <p>Al-Qalam University Chapter</p>
        </div>
    </div>
</div>

<script>
const images = [
"https://images.unsplash.com/photo-1509228627152-72ae9ae6848d",
"https://images.unsplash.com/photo-1523240795612-9a054b0db644",
"https://images.unsplash.com/photo-1529070538774-1843cb3265df"
];

let i = 0;

setInterval(() => {
    document.getElementById("slide").src = images[i];
    i = (i + 1) % images.length;
}, 3000);
</script>
<!-- FEATURE CARDS -->
<div class="grid md:grid-cols-3 gap-6 mt-6">

<div class="bg-white p-5 rounded-xl shadow hover:shadow-lg">
<h2 class="font-bold text-green-700">📖 Lectures</h2>
<p>Weekly Islamic teachings</p>
</div>

<div class="bg-white p-5 rounded-xl shadow mt-6">

<h2 class="font-bold mb-2">🕌 Prayer Times (Katsina)</h2>

<p id="prayer">Loading...</p>

</div>

<script>
fetch("https://api.aladhan.com/v1/timingsByCity?city=Katsina&country=Nigeria")
.then(res => res.json())
.then(data => {
    let t = data.data.timings;

    document.getElementById("prayer").innerHTML =
    "Fajr: " + t.Fajr + "<br>" +
    "Dhuhr: " + t.Dhuhr + "<br>" +
    "Asr: " + t.Asr + "<br>" +
    "Maghrib: " + t.Maghrib + "<br>" +
    "Isha: " + t.Isha;
});
</script>

<div class="bg-white p-5 rounded-xl shadow hover:shadow-lg">
<h2 class="font-bold text-green-700">📅 Activities</h2>
<p>All MSSN events</p>
</div>

<div class="bg-white p-5 rounded-xl shadow mt-6">

<h2 class="font-bold mb-2">📅 Islamic Date</h2>

<p id="hijri">Loading...</p>

</div>

<script>
fetch("https://api.aladhan.com/v1/gToH?date=" + new Date().toLocaleDateString())
.then(res => res.json())
.then(data => {
    document.getElementById("hijri").innerHTML =
    data.data.hijri.date + " AH";
});
</script>

</div>

<!-- ANNOUNCEMENTS -->
<h2 class="text-xl font-bold mt-8 mb-4">Announcements</h2>

<?php while($a = $announcements->fetch_assoc()): ?>
<div class="bg-white p-4 mb-3 rounded shadow">
    <b><?= $a['title'] ?></b>
    <p><?= $a['message'] ?></p>
    <small><?= $a['created_at'] ?? 'No date' ?></small>
</div>
<?php endwhile; ?>

<!-- ACTIVITIES -->
<h2 class="text-xl font-bold mt-8 mb-4">Activities</h2>

<?php while($act = $activities->fetch_assoc()): ?>
<div class="bg-white p-4 mb-3 rounded shadow">

    <?php if(!empty($act['image'])): ?>
        <img src="../uploads/<?= $act['image'] ?>" class="w-full h-40 object-cover rounded mb-2">
    <?php endif; ?>

    <b><?= $act['title'] ?></b>
    <p><?= $act['description'] ?></p>

    <a href="view_activity.php?id=<?= $act['id'] ?>" class="text-blue-600">
        View Details
    </a>

</div>
<?php endwhile; ?>

</div>

</body>
</html>