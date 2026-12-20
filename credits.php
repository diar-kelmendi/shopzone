<?php
require_once 'config/database.php';
require_once 'includes/illustrations.php';

// File name => what it shows, photographer, page on Unsplash
$photos = [
    'gaming-laptop' => ['Laptop with a glowing screen', 'Joshua Woroniecki', 'laptop-with-colorful-glowing-screen-lzh3hPtJz9c'],
];

// The product illustrations, by what they show: type => colours
$illustrations = [];
foreach (glob(__DIR__ . '/assets/images/illustrations/*-*.svg') as $file) {
    if (preg_match('/^([a-z0-9]+)-([a-z]+)\.svg$/D', basename($file), $match) && isset(ILLUSTRATIONS[$match[1]])) {
        $illustrations[$match[1]][] = $match[2];
    }
}
ksort($illustrations);
$scenes = [
    'scene-desk.svg' => 'A desk with a monitor, keyboard, lamp and plant (home page)',
    'scene-devices.svg' => 'Phones, a tablet and other devices (home page)',
    'scene-audio.svg' => 'Headphones, a speaker and a radio (home page)',
    'scene-shop-counter.svg' => 'A shopkeeper and a customer at a shop counter (About page)',
];

$page_title = 'Credits';
require_once 'includes/policy_start.php';
?>
            <p>These people and projects made the fonts, icons, pictures and code that this website uses. All files are stored on this website.</p>

            <h2>Illustrations</h2>
            <p>All product pictures and the drawings on the home and About pages were made for this project. They are simple drawings of generic objects: they don't show brand logos or the design of a real product. There are <?php echo array_sum(array_map('count', $illustrations)) + count($scenes); ?> files in the folder assets/images/illustrations.</p>
            <details class="credits-list">
                <summary>List of all illustrations</summary>
                <ul class="bullets">
                    <?php foreach ($illustrations as $type => $colours): ?>
                        <li><?php echo e(ucfirst(ILLUSTRATIONS[$type])); ?>: <?php echo e(implode(', ', array_map(fn($colour) => $type . '-' . $colour . '.svg', $colours))); ?></li>
                    <?php endforeach; ?>
                    <?php foreach ($scenes as $file => $title): ?>
                        <li><?php echo e($title); ?>: <?php echo e($file); ?></li>
                    <?php endforeach; ?>
                </ul>
            </details>

            <h2>Brands</h2>
            <p><?php echo e(BRAND_NOTICE); ?></p>

            <h2>Photos</h2>
            <p>The laptop photo on the home page comes from Unsplash and is used under the <a href="https://unsplash.com/license">Unsplash License</a>. It was made smaller.</p>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Photos">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Photo</th>
                            <th scope="col">Photographer</th>
                            <th scope="col">Source</th>
                            <th scope="col">File</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($photos as $file => [$title, $author, $source]): ?>
                            <tr>
                                <td><?php echo e($title); ?></td>
                                <td><?php echo e($author); ?></td>
                                <td><a href="https://unsplash.com/photos/<?php echo e($source); ?>">Unsplash<span class="visually-hidden">: <?php echo e($title); ?></span></a></td>
                                <td><?php echo e($file); ?>.jpg</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h2>Logo and drawings</h2>
            <p>The <?php echo e(SHOP_NAME); ?> logo, the browser icon and the "No image yet" picture were drawn for this project.</p>

            <h2>Font</h2>
            <p><a href="https://github.com/rsms/inter">Inter</a> by The Inter Project Authors, <a href="assets/fonts/inter/LICENSE.txt">SIL Open Font License 1.1</a>.</p>

            <h2>Icons</h2>
            <p><a href="https://fontawesome.com/">Font Awesome Free 6.4.0</a> by Fonticons, Inc. The icons are licensed under CC BY 4.0, the font files under the SIL Open Font License 1.1 and the code under the MIT License (<a href="assets/fontawesome/LICENSE.txt">full licence</a>).</p>

            <h2>AI assistant</h2>
            <p>The chat assistant uses <a href="https://build.nvidia.com/">NVIDIA NIM</a> through NVIDIA's API trial, with the model <a href="https://build.nvidia.com/nvidia/nemotron-3.5-lightning-30b-a3b">NVIDIA Nemotron 3.5 Lightning 30B A3B</a> (<code>nvidia/nemotron-3.5-lightning-30b-a3b</code>), <a href="https://openmdw.ai/license/1-1/">OpenMDW License 1.1</a>. Its answers can be wrong.</p>

            <h2>Code</h2>
            <p><a href="https://github.com/PHPMailer/PHPMailer">PHPMailer</a> by its authors sends the contact emails, <a href="phpmailer/LICENSE">LGPL 2.1</a>.</p>
<?php require_once 'includes/policy_end.php'; ?>
