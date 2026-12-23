FROM mysql:8.4
RUN microdnf remove -y mysql-shell \
    && microdnf update -y --disablerepo="mysql*" \
    && microdnf clean all
