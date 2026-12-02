import java.io.File
import java.util.Properties

plugins {
    id("com.android.application")
    id("kotlin-android")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

// Chave de envio da Play (fora do repositório).
// Padrão: C:/dev/ConexaoGrafica-chaves/monres/keystore.properties; outro caminho: variável MONRES_KEYSTORE_PROPERTIES.
// O arquivo tem storeFile (relativo ao próprio arquivo ou absoluto), storePassword, keyAlias e keyPassword.
val arquivoChave = System.getenv("MONRES_KEYSTORE_PROPERTIES")?.let { File(it) }
    ?: rootProject.file("../../../ConexaoGrafica-chaves/monres/keystore.properties")
val propsChave = Properties()
val temChaveRelease = arquivoChave.exists()
if (temChaveRelease) arquivoChave.inputStream().use { propsChave.load(it) }

android {
    namespace = "us.monres.monres_app"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = JavaVersion.VERSION_17.toString()
    }

    defaultConfig {
        applicationId = "us.monres.app"
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    signingConfigs {
        if (temChaveRelease) {
            create("release") {
                val f = File(propsChave.getProperty("storeFile"))
                storeFile = if (f.isAbsolute) f else File(arquivoChave.parentFile, f.path)
                storePassword = propsChave.getProperty("storePassword")
                keyAlias = propsChave.getProperty("keyAlias")
                keyPassword = propsChave.getProperty("keyPassword")
            }
        }
    }

    buildTypes {
        release {
            signingConfig = if (temChaveRelease) {
                signingConfigs.getByName("release")
            } else {
                logger.warn("keystore.properties do Monres não encontrado: release assinado com a chave de debug (não serve para a Play).")
                signingConfigs.getByName("debug")
            }
        }
    }
}

flutter {
    source = "../.."
}
