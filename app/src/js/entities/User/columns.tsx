// Copyright (c) 2025 Contributors to the Eclipse Foundation.
//
// See the NOTICE file(s) distributed with this work for additional
// information regarding copyright ownership.
//
// This program and the accompanying materials are made available under the
// terms of the Apache License, Version 2.0 which is available at
// https://www.apache.org/licenses/LICENSE-2.0
//
// SPDX-License-Identifier: Apache-2.0

import { BooleanColumn, getColumns } from "@arteneo/forge";
import React from "react";
import CertificatesExpand from "~app/components/Table/actions/CertificatesExpand";
import ResultChangePassword from "~app/components/Table/actions/ResultChangePassword";
import ResultVpnDownloadConfig from "~app/components/Table/actions/ResultVpnDownloadConfig";
import BuilderActionsColumn from "~app/components/Table/columns/BuilderActionsColumn";
import CertificateColumn from "~app/components/Table/columns/CertificateColumn";
import Disable from "~app/entities/User/actions/Disable";
import Enable from "~app/entities/User/actions/Enable";
import ResultResetLoginAttempts from "~app/entities/User/actions/ResultResetLoginAttempts";
import ResultResetTotpSecret from "~app/entities/User/actions/ResultResetTotpSecret";
import EnabledColumn from "~app/entities/User/columns/EnabledColumn";
import UsernameColumn from "~app/entities/User/columns/UsernameColumn";

const columns = {
    username: <UsernameColumn />,
    certificate: <CertificateColumn disableSorting certificateCategory={"technicianVpn"} />,
    enabled: <EnabledColumn disableSorting />,
    forcePasswordChange: <BooleanColumn />,
    disablePasswordExpire: <BooleanColumn />,
    tooManyFailedLoginAttempts: <BooleanColumn />,
    totpEnabled: <BooleanColumn />,
    roleAdmin: <BooleanColumn />,
    roleSmartems: <BooleanColumn />,
    roleVpn: <BooleanColumn />,
    roleVpnEndpointDevices: <BooleanColumn />,
    actions: (
        <BuilderActionsColumn
            {...{
                render: ({ editAction, deleteAction }) => (
                    <>
                        <CertificatesExpand entityPrefix="user" />
                        {editAction}
                        <ResultVpnDownloadConfig entityPrefix="user" />
                        <Enable />
                        <Disable />
                        <ResultChangePassword />
                        <ResultResetTotpSecret />
                        <ResultResetLoginAttempts />
                        {deleteAction}
                    </>
                ),
            }}
        />
    ),
};

export default getColumns(columns);
