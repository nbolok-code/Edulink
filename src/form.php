

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Registration</title>
</head>
<body>
    <div class="card">
        <h2>TEACHERS MANAGEMENT</h2>
        <!-- Form action is set to send_email.php -->
        <form method="post" action="send_email.php">
            <input type="hidden" name="id" id="teacherId">
            
            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" required>
            </div>


            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div class="form-group">
                <label for="role">Role:</label>
                <select id="role" name="role">
                    <option value="Teacher">Teacher</option>
                </select>
            </div>

            <div class="form-group">
                <label for="department">Department:</label>
                <select id="department" name="department">
                    <option value="ICT">ICT</option>
                    <option value="Nursing">Nursing</option>
                    <option value="BBA">BBA</option>
                </select>
            </div>

            <button type="submit" id="formSubmitButton">Add Teacher</button>
        </form>
    </div>
</body>
</html>
