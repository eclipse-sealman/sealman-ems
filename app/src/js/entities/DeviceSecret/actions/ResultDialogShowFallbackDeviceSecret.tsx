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

import { ColumnActionPathInterface } from "@arteneo/forge";
import { RemoveRedEyeOutlined } from "@mui/icons-material";
import { getIn } from "formik";
import React from "react";
import ButtonDialogShowDeviceSecret, {
    ButtonDialogShowDeviceSecretProps,
} from "~app/components/Common/ButtonDialogShowDeviceSecret";

type ResultDialogShowFallbackDeviceSecretProps = Omit<ButtonDialogShowDeviceSecretProps, "dialogProps"> &
    ColumnActionPathInterface;

const ResultDialogShowFallbackDeviceSecret = ({
    result,
    path,
    ...props
}: ResultDialogShowFallbackDeviceSecretProps) => {
    const [showDialog, setShowDialog] = React.useState(false);

    if (typeof result === "undefined") {
        throw new Error("ResultDialogShowFallbackDeviceSecret component: Missing required result prop");
    }

    const value = path ? getIn(result, path) : result;

    return (
        <ButtonDialogShowDeviceSecret
            {...{
                label: "action.showFallbackSecretValue",
                denyKey: "showFallbackSecretValue",
                denyBehavior: "hide",
                icon: <RemoveRedEyeOutlined />,
                dialogProps: {
                    title: "deviceSecretFallback.dialog.title",
                    titleVariables: {
                        deviceSecretName: value?.deviceTypeSecret?.name,
                    },
                    initializeEndpoint: "/devicesecret/" + value?.id + "/fallback/show",
                },
                deny: value?.deny,
                open: showDialog,
                onClose: () => setShowDialog(false),
                ...props,
            }}
        />
    );
};

export default ResultDialogShowFallbackDeviceSecret;
export { ResultDialogShowFallbackDeviceSecretProps };
