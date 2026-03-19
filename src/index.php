<?php

require __DIR__ . '/../vendor/autoload.php';

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverKeys;
use Facebook\WebDriver\WebDriverWait;

$host = 'http://selenium:4444/wd/hub';
$pageUrl = 'https://www.instructables.com/account/register/';


$driver = RemoteWebDriver::create($host, DesiredCapabilities::chrome());
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();


try {
    $driver->get($pageUrl);
    $wait = new WebDriverWait($driver, 20);

    $loginButton = $wait->until(
        WebDriverExpectedCondition::elementToBeClickable(
            WebDriverBy::xpath('//button[contains(text(), "Sign up with email")]')
        )
    );

    $loginButton->click();

    sleep(2);

    // Form
    $dobInputs = $wait->until(
        WebDriverExpectedCondition::presenceOfAllElementsLocatedBy(
            WebDriverBy::cssSelector('input[role="combobox"]')
        )
    );

    //Country & Region
    $dobInputs[0]->click();
    $dobInputs[0]->sendKeys('Germany');
    $dobInputs[0]->sendKeys(WebDriverKeys::ENTER);


    // Month
    $dobInputs[1]->click();
    $dobInputs[1]->sendKeys('January');
    $dobInputs[1]->sendKeys(WebDriverKeys::ENTER);
    // Day
    $dobInputs[2]->click();
    $dobInputs[2]->sendKeys('2');
    $dobInputs[2]->sendKeys(WebDriverKeys::ENTER);
    // Year
    $dobInputs[3]->click();
    $dobInputs[3]->sendKeys('2000');
    $dobInputs[3]->sendKeys(WebDriverKeys::ENTER);

    // Role
    $roleContainer = $wait->until(
        WebDriverExpectedCondition::presenceOfElementLocated(
            WebDriverBy::xpath('//label[.//span[text()="Your Role"]]//div[contains(@class,"control")]')
        )
    );
    $driver->executeScript("arguments[0].scrollIntoView(true);", [$roleContainer]);
    $roleContainer->click();
    usleep(300000);
    $roleOption = $wait->until(
        WebDriverExpectedCondition::visibilityOfElementLocated(
            WebDriverBy::xpath('//div[@role="option"]//span[text()="Hobbyist"]')
        )
    );

    $roleOption->click();
    $roleContainer->click();


    $nextButton = $driver->findElement(
        WebDriverBy::cssSelector('button[value="signupWithEmailStep2"]')
    );
    $nextButton->click();


    $email = 'test' . rand(1000, 9999) . '@mail.com';
    $username = 'anon' . rand(100000, 999999);

    echo "Using email: $email\n";
    echo "Using username: $username\n";

    sleep(2);

    $emailInput = $wait->until(
        WebDriverExpectedCondition::visibilityOfElementLocated(
            WebDriverBy::cssSelector('input[type="email"]')
        )
    );
    $emailInput->sendKeys($email);

    $usernameInput = $driver->findElement(
        WebDriverBy::name('username')
    );
    $usernameInput->sendKeys($username);

    $passwordInput = $driver->findElement(
        WebDriverBy::cssSelector('input[type="password"]')
    );
    $passwordInput->sendKeys('Password123!');

    $tosCheckbox = $driver->findElement(
        WebDriverBy::name('agreeToTOS')
    );

    if ( !$tosCheckbox->isSelected() ) {
        $tosCheckbox->click();
    }

    //ReCaptcha
    $iframe = $driver->findElement(
        WebDriverBy::cssSelector('iframe[src*="recaptcha"]')
    );
    $src = $iframe->getAttribute('src');
    preg_match('/k=([^&]+)/', $src, $matches);
    $siteKey = $matches[1];

    echo "\nSiteKey: $siteKey\n";

    $apiKey = $_ENV['API_KEY'];

    if (!$apiKey) {
        throw new Exception("No Api key provided");
    }

    $request = file_get_contents(
        "http://2captcha.com/in.php?key=$apiKey&method=userrecaptcha&googlekey=$siteKey&pageurl=$pageUrl"
    );

    if ( strpos($request, 'OK|') === false ) {
        throw new Exception("2Captcha error: $request");
    }

    $captchaId = explode('|', $request)[1];
    echo "\nCaptcha ID: $captchaId\n";


    $token = null;

    for ($i = 0; $i < 20; $i++) {
        sleep(5);

        $response = file_get_contents(
            "http://2captcha.com/res.php?key=$apiKey&action=get&id=$captchaId"
        );

        if ( $response === 'CAPCHA_NOT_READY' ) {
            echo "Waiting captcha...\n";
            continue;
        }

        if ( strpos($response, 'OK|') !== false ) {
            $token = explode('|', $response)[1];
            break;
        }

        throw new Exception("2Captcha error: $response");
    }

    if ( !$token ) {
        throw new Exception("Captcha not solved");
    }

    echo "Captcha solved!\n";

    $driver->executeScript("
        document.getElementById('g-recaptcha-response').style.display = 'block';
        document.getElementById('g-recaptcha-response').value = '$token';
    ");

    $driver->executeScript("
     document.getElementById('g-recaptcha-response').innerHTML = '$token';
    ");


    $driver->findElement(
        WebDriverBy::cssSelector('button[type="submit"]')
    )->click();

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
} finally {
    $driver->quit();
}
