/// Endereço da API. Em produção é o próprio site; para testar com o servidor local
/// (tool/mock_api.py) rode com --dart-define=API_BASE=http://10.0.2.2:8787
const String apiBase = String.fromEnvironment('API_BASE', defaultValue: 'https://monres.us');

const String siteUrl = 'https://www.monres.us';
const String politicaPrivacidadeUrl = 'https://monres.us/home/privacy_policy';
const String termosUrl = 'https://monres.us/home/terms_and_condition';

/// Usado quando a API ainda não respondeu (primeira abertura sem internet).
const String whatsappVendasPadrao = 'https://wa.me/5562999073640';
