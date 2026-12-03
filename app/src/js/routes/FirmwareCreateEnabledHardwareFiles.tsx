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

import { Form } from "@arteneo/forge";
import { MemoryOutlined } from "@mui/icons-material";
import { cloneDeep } from "lodash";
import React from "react";
import { useNavigate, useParams } from "react-router";
import Surface from "~app/components/Common/Surface";
import SurfaceTitle, { SurfaceTitleProps } from "~app/components/Common/SurfaceTitle";
import { DeviceTypeInterface } from "~app/entities/DeviceType/definitions";
import composeGetFields from "~app/entities/Firmware/createFields";
import { getFeatureName } from "~app/entities/Firmware/utilities";
import { FeatureType } from "~app/enums/Feature";
import CrudFieldset from "~app/fieldsets/CrudFieldset";
import useEndpoint from "~app/hooks/useEndpoint";

const FirmwareCreateEnabledHardwareFiles = () => {
    const navigate = useNavigate();
    const { deviceTypeId, feature } = useParams();

    const { object: deviceType } = useEndpoint<DeviceTypeInterface>("/options/devicetype/" + deviceTypeId);
    if (typeof deviceType === "undefined") {
        return null;
    }

    const getFields = composeGetFields(deviceType, feature as FeatureType);
    const fields = getFields(["name", "version", "requiredFirmware"]);

    const featureName = getFeatureName(deviceType, feature as FeatureType);
    const titleProps: SurfaceTitleProps = {
        title: "route.title.firmware",
        titleTo: "/firmware/list",
        subtitle: "route.subtitle.create",
        hint: "route.hint.firmwareCreateEnabledHardwareFiles",
        hintVariables: { deviceType: deviceType.name, feature: featureName },
        icon: <MemoryOutlined />,
    };

    return (
        <>
            <SurfaceTitle {...titleProps} />
            <Surface>
                <Form
                    {...{
                        endpoint: "/firmware/enabledhardwarefiles/create",
                        children: <CrudFieldset {...{ fields }} />,
                        changeSubmitValues: (values) => ({
                            deviceType: deviceTypeId,
                            feature,
                            ...cloneDeep(values),
                        }),
                        onSubmitSuccess: (defaultOnSubmitSuccess, values, helpers, response) => {
                            defaultOnSubmitSuccess();
                            navigate("/firmwarehardwarefile/" + response.data.id + "/list");
                        },
                        fields,
                    }}
                />
            </Surface>
        </>
    );
};

export default FirmwareCreateEnabledHardwareFiles;
