<?php
declare(strict_types=1);

const UPLOAD_DIR = __DIR__ . '/../uploads/'; // One folder for each kind: medicines and users
const PICTURE_TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

/** Shown when a medicine has no picture of its own. */
const CATEGORY_ICONS = [
    'Tablets' => 'fa-tablets', 'Capsules' => 'fa-capsules', 'Syrups' => 'fa-bottle-droplet', 'Injections' => 'fa-syringe',
    'Antibiotics' => 'fa-bacteria', 'Vitamins' => 'fa-lemon', 'Minerals' => 'fa-gem', 'Medical Equipment' => 'fa-stethoscope',
];

/** Stores an uploaded picture and returns its file name, or null when none was sent. */
function store_picture(string $field, string $folder = 'medicines'): ?string
{
    $dir = UPLOAD_DIR . $folder . '/';
    $f = $_FILES[$field] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > 5 * 1024 * 1024) {
        throw new UserError('The picture must be smaller than 5 MB.');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new UserError('The picture could not be uploaded. Please try again.');
    }
    // The type comes from the file's contents; its name and stated type are ignored.
    $ext = PICTURE_TYPES[@getimagesize($f['tmp_name'])[2] ?? 0] ?? throw new UserError('The picture must be a JPG, PNG or WebP image.');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) {
        throw new RuntimeException("Cannot write to uploads/$folder.");
    }
    return $name;
}

function delete_picture(?string $name, string $folder = 'medicines'): void
{
    if ($name && preg_match('/^[0-9a-f]{32}\.\w+$/', $name) && is_file(UPLOAD_DIR . "$folder/$name")) {
        unlink(UPLOAD_DIR . "$folder/$name");
    }
}

function picture_url(?string $name): ?string { return $name ? 'uploads/medicines/' . $name : null; }
function category_icon(?string $category): string { return CATEGORY_ICONS[$category ?? ''] ?? 'fa-pills'; }

/** Small square picture. It is decorative: the medicine's name is always beside it. */
function medicine_picture(?string $image, ?string $category, string $class = ''): string
{
    $inner = $image ? '<img src="' . e(picture_url($image)) . '" alt="" loading="lazy">' : '<i class="fa-solid ' . category_icon($category) . '"></i>';
    return '<span class="med-pic ' . $class . '">' . $inner . '</span>';
}

/** A user's round profile picture, or the first letter of their name. */
function user_avatar(array $user): string
{
    return '<span class="avatar">' . ($user['picture'] ? '<img src="uploads/users/' . e($user['picture']) . '" alt="">' : e(mb_strtoupper(mb_substr($user['full_name'], 0, 1)))) . '</span>';
}

/** Profile picture input with its preview. $current is the saved file name, if any. */
function user_picture_field(?string $current): string
{
    return '<div class="picture-field"><div id="picturePreview"><span class="med-pic large">' . ($current ? '<img src="uploads/users/' . e($current) . '" alt="">' : '<i class="fa-solid fa-user"></i>') . '</span></div>'
        . '<div><label class="form-label" for="picture">Profile Picture</label><input class="form-control" type="file" id="picture" name="picture" accept="image/jpeg,image/png,image/webp" data-picture="#picturePreview"><div class="form-text">JPG, PNG or WebP, up to 5 MB.</div>'
        . ($current ? '<label class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_picture" value="1"><span>Remove this picture</span></label>' : '') . '</div></div>';
}
