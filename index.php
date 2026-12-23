<?php
// Single-page DIT-inspired application form for XAMPP. Applications are stored privately in applications.json.
$dataFile = __DIR__ . '/applications.json';
$errors = [];
$success = '';
$submitted = null;

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$programmes = [
    'Bachelor Degree' => [
        'Bachelor of Engineering in Civil Engineering',
        'Bachelor of Engineering in Computer Engineering',
        'Bachelor of Engineering in Electrical Engineering',
        'Bachelor of Engineering in Electronics and Telecommunications Engineering',
        'Bachelor of Engineering in Mechanical Engineering',
        'Bachelor of Technology in Laboratory Sciences',
        'Bachelor of Engineering in Oil and Gas Engineering',
        'Bachelor of Engineering in Mining Engineering',
        'Bachelor of Engineering in Biomedical Equipment Engineering',
    ],
    'Ordinary Diploma' => [
        'Ordinary Diploma in Civil Engineering',
        'Ordinary Diploma in Computer Engineering',
        'Ordinary Diploma in Electrical Engineering',
        'Ordinary Diploma in Renewable Energy Technology',
        'Ordinary Diploma in Biomedical Equipment Engineering',
        'Ordinary Diploma in Electronics and Telecommunications Engineering',
        'Ordinary Diploma in Mechanical Engineering',
        'Ordinary Diploma in Science and Laboratory Technology',
        'Ordinary Diploma in Mining Engineering',
        'Ordinary Diploma in Information Technology',
        'Ordinary Diploma in Communication System Technology',
        'Ordinary Diploma in Multimedia and Film Technology',
        'Ordinary Diploma in Food Science and Technology',
        'Ordinary Diploma in Biotechnology',
        'Ordinary Diploma in Leather Processing Technologies',
        'Ordinary Diploma in Industrial Automation Engineering',
    ],
    'Master\'s Degree' => [
        'Master of Engineering in Maintenance Management',
        'Master of Technology in Computing and Communications',
        'Master of Engineering in Sustainable Energy Engineering',
        'Master in Computational Science and Engineering',
        'Master of Science in Cyber Security and Digital Forensic',
        'Master of Information Systems Engineering and Management',
        'Master of Engineering in Telecommunication Systems and Networks',
    ],
    'NVA Certificate' => ['Information Technology (NVA I-III)'],
];

$fields = [
    'full_name', 'gender', 'date_of_birth', 'nationality', 'email', 'phone', 'address',
    'admission_level', 'qualification_route', 'form_iv_index', 'form_iv_year',
    'form_vi_index', 'form_vi_year', 'equivalent_index', 'previous_institution',
    'previous_qualification', 'gpa',
];
$form = [];
foreach ($fields as $field) $form[$field] = trim((string)($_POST[$field] ?? ''));
$choices = array_map(static fn($choice) => trim((string)$choice), (array)($_POST['programme_choices'] ?? []));
$choices = array_slice($choices, 0, 3);
$choices = array_pad($choices, 3, '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $genders = ['Female', 'Male', 'Prefer not to say'];
    $routes = ['ACSEE (Form VI)', 'CSEE (Form IV)', 'Ordinary Diploma / FTC', 'Equivalent qualification', 'Postgraduate qualification'];

    foreach (['full_name', 'gender', 'date_of_birth', 'nationality', 'email', 'phone', 'address', 'admission_level', 'qualification_route', 'form_iv_index', 'form_iv_year'] as $required) {
        if ($form[$required] === '') $errors[] = 'Please complete all required fields.';
    }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($form['gender'] !== '' && !in_array($form['gender'], $genders, true)) $errors[] = 'Please select a valid gender option.';
    if ($form['admission_level'] !== '' && !array_key_exists($form['admission_level'], $programmes)) $errors[] = 'Please select a valid admission level.';
    if ($form['qualification_route'] !== '' && !in_array($form['qualification_route'], $routes, true)) $errors[] = 'Please select a valid qualification route.';

    $dob = DateTime::createFromFormat('!Y-m-d', $form['date_of_birth']);
    if ($form['date_of_birth'] !== '' && (!$dob || $dob->format('Y-m-d') !== $form['date_of_birth'] || $form['date_of_birth'] > date('Y-m-d'))) {
        $errors[] = 'Please enter a valid date of birth that is not in the future.';
    }
    foreach (['form_iv_year', 'form_vi_year'] as $yearField) {
        if ($form[$yearField] !== '' && (!ctype_digit($form[$yearField]) || (int)$form[$yearField] < 1950 || (int)$form[$yearField] > (int)date('Y'))) {
            $errors[] = 'Please enter a valid examination year.';
            break;
        }
    }
    if ($form['admission_level'] !== '' && isset($programmes[$form['admission_level']])) {
        $validChoices = $programmes[$form['admission_level']];
        $selected = array_values(array_filter($choices, static fn($choice) => $choice !== ''));
        if (!$selected) $errors[] = 'Please select at least one programme preference.';
        foreach ($selected as $choice) {
            if (!in_array($choice, $validChoices, true)) {
                $errors[] = 'One or more programme preferences are invalid for the selected admission level.';
                break;
            }
        }
        if (count($selected) !== count(array_unique($selected))) $errors[] = 'Please choose a different programme for each preference.';
    }

    if (!$errors) {
        $applications = [];
        if (is_file($dataFile)) {
            $saved = json_decode((string)file_get_contents($dataFile), true);
            if (is_array($saved)) $applications = $saved;
        }
        $application = $form;
        $application['programme_choices'] = array_values(array_filter($choices, static fn($choice) => $choice !== ''));
        $application['submitted_at'] = date('Y-m-d H:i:s');
        array_unshift($applications, $application);
        try {
            $encoded = json_encode($applications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (file_put_contents($dataFile, $encoded . PHP_EOL, LOCK_EX) === false) {
                $errors[] = 'Could not save your application. Check that this folder is writable.';
            } else {
                $success = 'Your application has been submitted successfully.';
                $submitted = $application;
                $_POST = [];
                foreach ($fields as $field) $form[$field] = '';
                $choices = array_fill(0, 3, '');
            }
        } catch (JsonException $exception) {
            $errors[] = 'Your application could not be saved. Please review your information and try again.';
        }
    }
}

function inputValue(array $form, string $name): string {
    return h($form[$name] ?? '');
}

// Labels for the details shown after a successful submission, grouped like the form sections.
$summarySections = [
    '1. Personal Information' => ['full_name' => 'Full name', 'gender' => 'Gender', 'date_of_birth' => 'Date of birth', 'nationality' => 'Nationality'],
    '2. Contact Information' => ['email' => 'Email address', 'phone' => 'Mobile phone', 'address' => 'Residential address'],
    '3. Programme Application' => ['admission_level' => 'Admission level', 'qualification_route' => 'Qualification route'],
    '4. Education Background' => [
        'form_iv_index' => 'Form IV index number', 'form_iv_year' => 'Form IV examination year',
        'form_vi_index' => 'Form VI index number', 'form_vi_year' => 'Form VI examination year',
        'equivalent_index' => 'Equivalent / AVN number', 'previous_institution' => 'Previous institution',
        'previous_qualification' => 'Highest qualification', 'gpa' => 'GPA (if applicable)',
    ],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>DIT Admission Application</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
  <main class="mx-auto max-w-5xl px-4 py-8 sm:py-12">
    <header class="mb-8 rounded-2xl bg-white px-6 py-8 text-center shadow-sm sm:px-10">
      <img src="https://admission.dit.ac.tz/images/dit-logo-transparent.png" alt="Dar es Salaam Institute of Technology crest" class="mx-auto mb-4 h-24 w-auto object-contain sm:h-28">
      <p class="text-sm font-semibold uppercase tracking-[.18em] text-indigo-700">Dar es Salaam Institute of Technology</p>
      <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Admission Application</h1>
      <p class="mx-auto mt-3 max-w-2xl text-slate-600">Complete your personal, education and programme details. Fields marked <span class="text-red-600">*</span> are required.</p>
    </header>

    <section class="rounded-2xl bg-white p-5 shadow-lg shadow-slate-200/70 sm:p-8">
      <?php if ($success): ?><div role="status" class="mb-6 rounded-lg bg-emerald-50 px-4 py-3 text-emerald-800"><?= h($success) ?></div><?php endif; ?>
      <?php if ($errors): ?>
        <div role="alert" class="mb-6 rounded-lg bg-red-50 px-4 py-3 text-red-800">
          <p class="font-semibold">Please review your application:</p>
          <ul class="mt-1 list-inside list-disc"><?php foreach (array_unique($errors) as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <?php if ($submitted): ?>
        <div class="space-y-8">
          <div>
            <h2 class="text-2xl font-bold text-slate-900">Application details</h2>
            <p class="mt-1 text-sm text-slate-600">Submitted on <?= h($submitted['submitted_at']) ?>. These are the details you sent.</p>
          </div>
          <?php foreach ($summarySections as $title => $labels): ?>
            <section>
              <h3 class="mb-3 text-xl font-bold text-slate-900"><?= h($title) ?></h3>
              <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($labels as $name => $label): if ($submitted[$name] === '') continue; ?>
                  <div class="<?= $name === 'address' ? 'sm:col-span-2 lg:col-span-3' : '' ?>">
                    <dt class="text-sm font-medium text-slate-500"><?= h($label) ?></dt>
                    <dd class="mt-1 whitespace-pre-line break-words font-semibold text-slate-900"><?= h($submitted[$name]) ?></dd>
                  </div>
                <?php endforeach; ?>
              </dl>
              <?php if ($title === '3. Programme Application'): ?>
                <div class="mt-4 rounded-xl bg-indigo-50/70 p-4 sm:p-5">
                  <p class="mb-2 text-sm font-semibold text-indigo-950">Programme preferences</p>
                  <ol class="list-inside list-decimal space-y-1 font-semibold text-slate-900">
                    <?php foreach ($submitted['programme_choices'] as $choice): ?><li><?= h($choice) ?></li><?php endforeach; ?>
                  </ol>
                </div>
              <?php endif; ?>
            </section>
          <?php endforeach; ?>
          <div class="border-t border-slate-200 pt-5">
            <a href="<?= h($_SERVER['SCRIPT_NAME'] ?? '') ?>" class="inline-block w-full rounded-lg bg-indigo-700 px-5 py-3 text-center font-semibold text-white transition hover:bg-indigo-800 focus:outline-none focus:ring-4 focus:ring-indigo-200 sm:w-auto">Start a new application</a>
          </div>
        </div>
      <?php else: ?>
      <form method="post" action="" class="space-y-8">
        <fieldset class="space-y-4">
          <legend class="mb-1 text-xl font-bold text-slate-900">1. Personal Information</legend>
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <label class="block text-sm font-medium sm:col-span-2">Full name <span class="text-red-600">*</span><input required name="full_name" value="<?= inputValue($form, 'full_name') ?>" autocomplete="name" class="form-input"></label>
            <label class="block text-sm font-medium">Gender <span class="text-red-600">*</span><select required name="gender" class="form-select"><option value="">Select gender</option><?php foreach (['Female', 'Male', 'Prefer not to say'] as $option): ?><option <?= $form['gender'] === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></select></label>
            <label class="block text-sm font-medium">Date of birth <span class="text-red-600">*</span><input required type="date" name="date_of_birth" max="<?= date('Y-m-d') ?>" value="<?= inputValue($form, 'date_of_birth') ?>" class="form-input"></label>
            <label class="block text-sm font-medium">Nationality <span class="text-red-600">*</span><input required name="nationality" value="<?= inputValue($form, 'nationality') ?>" autocomplete="country-name" class="form-input"></label>
          </div>
        </fieldset>

        <fieldset class="space-y-4">
          <legend class="mb-1 text-xl font-bold text-slate-900">2. Contact Information</legend>
          <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium">Email address <span class="text-red-600">*</span><input required type="email" name="email" value="<?= inputValue($form, 'email') ?>" autocomplete="email" class="form-input"></label>
            <label class="block text-sm font-medium">Mobile phone <span class="text-red-600">*</span><input required type="tel" name="phone" value="<?= inputValue($form, 'phone') ?>" autocomplete="tel" class="form-input"></label>
            <label class="block text-sm font-medium sm:col-span-2">Residential address <span class="text-red-600">*</span><textarea required name="address" rows="2" autocomplete="street-address" class="form-input"><?= inputValue($form, 'address') ?></textarea></label>
          </div>
        </fieldset>

        <fieldset class="space-y-4">
          <legend class="mb-1 text-xl font-bold text-slate-900">3. Programme Application</legend>
          <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium">Admission level <span class="text-red-600">*</span><select required name="admission_level" class="form-select"><option value="">Select level</option><?php foreach ($programmes as $level => $options): ?><option value="<?= h($level) ?>" <?= $form['admission_level'] === $level ? 'selected' : '' ?>><?= h($level) ?></option><?php endforeach; ?></select></label>
            <label class="block text-sm font-medium">Qualification route <span class="text-red-600">*</span><select required name="qualification_route" class="form-select"><option value="">Select qualification route</option><?php foreach (['ACSEE (Form VI)', 'CSEE (Form IV)', 'Ordinary Diploma / FTC', 'Equivalent qualification', 'Postgraduate qualification'] as $route): ?><option <?= $form['qualification_route'] === $route ? 'selected' : '' ?>><?= h($route) ?></option><?php endforeach; ?></select></label>
          </div>
          <div class="rounded-xl bg-indigo-50/70 p-4 sm:p-5">
            <p class="mb-3 text-sm font-semibold text-indigo-950">Programme preferences <span class="text-red-600">*</span> <span class="font-normal text-indigo-800">Choose at least one, in order of preference; duplicate choices are not allowed.</span></p>
            <div class="grid gap-3 sm:grid-cols-3">
              <?php for ($i = 0; $i < 3; $i++): ?>
                <label class="block text-sm font-medium">Preference <?= $i + 1 ?><?= $i === 0 ? ' *' : '' ?><select name="programme_choices[]" <?= $i === 0 ? 'required' : '' ?> class="form-select"><option value="">Select programme</option><?php foreach ($programmes as $group => $options): ?><optgroup label="<?= h($group) ?>"><?php foreach ($options as $option): ?><option value="<?= h($option) ?>" <?= $choices[$i] === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select></label>
              <?php endfor; ?>
            </div>
          </div>
        </fieldset>

        <fieldset class="space-y-4">
          <legend class="mb-1 text-xl font-bold text-slate-900">4. Education Background</legend>
          <p class="text-sm text-slate-600">Enter the examination details relevant to your application. DIT verification is not performed by this prototype.</p>
          <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <label class="block text-sm font-medium">Form IV index number <span class="text-red-600">*</span><input required name="form_iv_index" value="<?= inputValue($form, 'form_iv_index') ?>" placeholder="e.g. S0110/0064/2022" class="form-input"></label>
            <label class="block text-sm font-medium">Form IV examination year <span class="text-red-600">*</span><input required type="number" min="1950" max="<?= date('Y') ?>" name="form_iv_year" value="<?= inputValue($form, 'form_iv_year') ?>" class="form-input"></label>
            <label class="block text-sm font-medium">Form VI index number<input name="form_vi_index" value="<?= inputValue($form, 'form_vi_index') ?>" class="form-input"></label>
            <label class="block text-sm font-medium">Form VI examination year<input type="number" min="1950" max="<?= date('Y') ?>" name="form_vi_year" value="<?= inputValue($form, 'form_vi_year') ?>" class="form-input"></label>
            <label class="block text-sm font-medium">Equivalent / AVN number<input name="equivalent_index" value="<?= inputValue($form, 'equivalent_index') ?>" class="form-input"></label>
            <label class="block text-sm font-medium">Previous institution<input name="previous_institution" value="<?= inputValue($form, 'previous_institution') ?>" class="form-input"></label>
            <label class="block text-sm font-medium">Highest qualification<input name="previous_qualification" value="<?= inputValue($form, 'previous_qualification') ?>" class="form-input"></label>
            <label class="block text-sm font-medium">GPA (if applicable)<input name="gpa" value="<?= inputValue($form, 'gpa') ?>" inputmode="decimal" class="form-input"></label>
          </div>
        </fieldset>

        <div class="border-t border-slate-200 pt-5">
          <p class="mb-4 text-sm text-slate-500">Please make sure your details are accurate. This form does not verify examination records or constitute an official DIT admission application.</p>
          <button type="submit" class="w-full rounded-lg bg-indigo-700 px-5 py-3 font-semibold text-white transition hover:bg-indigo-800 focus:outline-none focus:ring-4 focus:ring-indigo-200 sm:w-auto">Submit application</button>
        </div>
      </form>
      <?php endif; ?>
    </section>
    <footer class="py-6 text-center text-xs text-slate-500">Dar es Salaam Institute of Technology - Admission Application</footer>
  </main>
  <style>
    .form-input,.form-select{display:block;width:100%;margin-top:.375rem;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;padding:.65rem .75rem;color:#1e293b;outline:none}
    .form-input:focus,.form-select:focus{border-color:#4f46e5;box-shadow:0 0 0 3px #e0e7ff}
  </style>
</body>
</html>
