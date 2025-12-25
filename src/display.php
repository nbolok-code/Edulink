<?php
if($_SERVER[REQUEST_METHOD]=="POST"){
    $name=htmlspecialchars($_POST['username']);
    $email=htmlspecialchars($_POST['email']);
    echo "Name: " . $name . "<br>Email: ". $email;
}

?>
<div class="flex-item attendance-section">
    <h2>Courses Offered</h2>
    <ul>
        <?php foreach ($courses as $course): ?>
            <li><?php echo htmlspecialchars($course['course_name']); ?></li>
        <?php endforeach; ?>
    </ul>
</div>