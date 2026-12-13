export class Config {
    static url = window.location.origin;

    static serviceUrl(port) {
        return `${window.location.protocol}//${window.location.hostname}:${port}`;
    }

    static cdmUrl = Config.serviceUrl(8082);
    static nitroUrl = Config.serviceUrl(8081);
}
